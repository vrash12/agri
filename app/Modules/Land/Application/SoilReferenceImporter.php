<?php

namespace App\Modules\Land\Application;

use App\Support\GeoGeometry;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Reads a soil or land-suitability map (GeoJSON, KML or KMZ) into validated
 * polygons with sanitized string properties. Nothing is fetched from the
 * network and the uploaded file itself is never stored.
 */
final class SoilReferenceImporter
{
    public const EXTENSIONS = ['geojson', 'json', 'kml', 'kmz'];

    public const MAX_BYTES = 20 * 1024 * 1024;

    public const MAX_FEATURES = 5000;

    /** GeoGeometry validation is quadratic per shape: ~1.4 s for 1,000 points on a developer machine. */
    public const MAX_FEATURE_VERTICES = 1000;

    /** Sum of squared point counts across the file; keeps one upload's validation to roughly 15 seconds. */
    public const VALIDATION_BUDGET = 10_000_000;

    public const MAX_PROPERTIES = 40;

    public const MAX_DETECTED_KEYS = 80;

    public const MAX_KEY_LENGTH = 64;

    public const MAX_VALUE_LENGTH = 200;

    /** Longitude/latitude envelope of the Philippines. */
    public const BOUNDS = ['min_lng' => 116.0, 'max_lng' => 127.0, 'min_lat' => 4.0, 'max_lat' => 21.5];

    public const SKIP_REASONS = [
        'not_polygon' => 'not polygons',
        'outside_philippines' => 'outside the Philippines',
        'too_detailed' => 'too detailed (over 1,000 points)',
        'invalid_geometry' => 'invalid shapes',
    ];

    private const KMZ_MAX_ENTRIES = 200;

    public function __construct(private GeoGeometry $geometry) {}

    /**
     * @return array{
     *     features: list<array{properties: array<string, string>, geometry: array<string, mixed>, bounds: array{min_lat: float, max_lat: float, min_lng: float, max_lng: float}}>,
     *     detected: list<array{key: string, samples: list<string>}>,
     *     skipped: array<string, int>,
     *     skipped_count: int,
     *     checksum: string
     * }
     */
    public function import(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        if (! in_array($extension, self::EXTENSIONS, true)) {
            throw new InvalidArgumentException('Upload a GeoJSON (.geojson or .json), KML or KMZ file.');
        }
        if ((int) $file->getSize() > self::MAX_BYTES) {
            throw new InvalidArgumentException('The map file is larger than 20 MB. Split it into smaller files.');
        }

        $contents = $extension === 'kmz' ? $this->readKmz((string) $file->getRealPath()) : file_get_contents((string) $file->getRealPath());
        if (! is_string($contents) || trim($contents) === '') {
            throw new InvalidArgumentException('The map file is empty or unreadable.');
        }
        // Remove a UTF-8 byte-order mark written by some desktop GIS exports.
        $contents = str_starts_with($contents, "\xEF\xBB\xBF") ? substr($contents, 3) : $contents;

        $candidates = in_array($extension, ['geojson', 'json'], true)
            ? $this->fromGeoJson($contents)
            : $this->fromKml($contents);
        unset($contents);

        return $this->build($candidates);
    }

    /** Scalar text only: invalid UTF-8 and control/format characters removed, whitespace collapsed, length capped. */
    public static function cleanText(mixed $value, int $maximum = self::MAX_VALUE_LENGTH): ?string
    {
        if (is_bool($value)) {
            $value = $value ? 'true' : 'false';
        } elseif (is_int($value) || (is_float($value) && is_finite($value))) {
            $value = (string) $value;
        }
        if (! is_string($value)) {
            return null;
        }

        $value = (string) preg_replace('/[\p{Cc}\p{Cf}\s]+/u', ' ', mb_scrub($value, 'UTF-8'));
        $value = trim($value);

        return $value === '' ? null : mb_substr($value, 0, $maximum);
    }

    /** @param  array<string, int>  $skipped */
    public static function describeSkipped(array $skipped): string
    {
        $parts = [];
        foreach (self::SKIP_REASONS as $reason => $label) {
            if (($skipped[$reason] ?? 0) > 0) {
                $parts[] = number_format($skipped[$reason]).' '.$label;
            }
        }

        return implode(', ', $parts);
    }

    private function readKmz(string $path): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new InvalidArgumentException('KMZ import requires the PHP ZIP extension. Upload KML or GeoJSON instead.');
        }

        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            throw new InvalidArgumentException('The KMZ archive could not be opened.');
        }

        try {
            $chosen = null;
            for ($index = 0; $index < min($archive->numFiles, self::KMZ_MAX_ENTRIES); $index++) {
                $stat = $archive->statIndex($index);
                if (! is_array($stat) || strtolower(pathinfo((string) $stat['name'], PATHINFO_EXTENSION)) !== 'kml') {
                    continue;
                }
                if ($chosen === null || strtolower(basename((string) $stat['name'])) === 'doc.kml') {
                    $chosen = $stat;
                }
            }
            if ($chosen === null) {
                throw new InvalidArgumentException('The KMZ archive does not contain a KML map.');
            }
            // Check the declared size, then read at most one byte past the limit in case the header understates it.
            if ((int) $chosen['size'] > self::MAX_BYTES) {
                throw new InvalidArgumentException('The map inside the KMZ is larger than 20 MB. Split it into smaller files.');
            }
            $kml = $archive->getFromIndex((int) $chosen['index'], self::MAX_BYTES + 1);
        } finally {
            $archive->close();
        }

        if (! is_string($kml) || $kml === '') {
            throw new InvalidArgumentException('The KML inside the KMZ archive could not be read.');
        }
        if (strlen($kml) > self::MAX_BYTES) {
            throw new InvalidArgumentException('The map inside the KMZ is larger than 20 MB. Split it into smaller files.');
        }

        return $kml;
    }

    /** @return list<array{geometry: mixed, properties: array<mixed>}> */
    private function fromGeoJson(string $contents): array
    {
        $json = json_decode($contents, true, 64);
        if (! is_array($json)) {
            throw new InvalidArgumentException('The file is not valid GeoJSON.');
        }

        $crs = $json['crs']['properties']['name'] ?? null;
        if (is_string($crs) && ! preg_match('/CRS84|4326/i', $crs)) {
            throw new InvalidArgumentException('This GeoJSON uses a projected coordinate system. Export it as WGS 84 longitude/latitude (EPSG:4326) and upload it again.');
        }

        $type = $json['type'] ?? null;
        if ($type === 'FeatureCollection' && is_array($json['features'] ?? null)) {
            $features = $json['features'];
        } elseif ($type === 'Feature') {
            $features = [$json];
        } else {
            throw new InvalidArgumentException('Upload a GeoJSON FeatureCollection of Polygon or MultiPolygon features.');
        }
        unset($json);
        $this->assertFeatureCount(count($features));

        $candidates = [];
        foreach ($features as $feature) {
            $candidates[] = [
                'geometry' => is_array($feature) ? ($feature['geometry'] ?? null) : null,
                'properties' => is_array($feature) && is_array($feature['properties'] ?? null) ? $feature['properties'] : [],
            ];
        }

        return $candidates;
    }

    /** @return list<array{geometry: mixed, properties: array<mixed>}> */
    private function fromKml(string $contents): array
    {
        // KML never needs a document type; refusing one blocks entity expansion and external entities.
        if (preg_match('/<!DOCTYPE|<!ENTITY/i', $contents)) {
            throw new InvalidArgumentException('KML files with a document type declaration are not accepted. Export the map again without it.');
        }

        // UTF-16 or UTF-7 bytes would hide a document type from the check above but not from the parser.
        $encoding = preg_match('/\A[^<]*<\?xml[^>]*\bencoding\s*=\s*["\']([^"\']+)/i', $contents, $match) ? strtolower($match[1]) : 'utf-8';
        if (str_contains($contents, "\0") || ! in_array($encoding, ['utf-8', 'us-ascii', 'iso-8859-1', 'windows-1252'], true)) {
            throw new InvalidArgumentException('Save the KML file as UTF-8 and upload it again.');
        }

        $previous = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($contents, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        if (! $xml instanceof SimpleXMLElement || strtolower($xml->getName()) !== 'kml') {
            throw new InvalidArgumentException('The file is not a valid KML document.');
        }

        // local-name() reads KML with or without the OGC namespace.
        $placemarks = $xml->xpath('//*[local-name()="Placemark"]') ?: [];
        $this->assertFeatureCount(count($placemarks));

        $candidates = [];
        foreach ($placemarks as $placemark) {
            $candidates[] = ['geometry' => $this->kmlGeometry($placemark), 'properties' => $this->kmlProperties($placemark)];
        }

        return $candidates;
    }

    /** @return array<string, mixed>|null */
    private function kmlGeometry(SimpleXMLElement $placemark): ?array
    {
        $polygons = [];
        foreach ($placemark->xpath('.//*[local-name()="Polygon"]') ?: [] as $polygon) {
            $outer = $polygon->xpath('./*[local-name()="outerBoundaryIs"]/*[local-name()="LinearRing"]/*[local-name()="coordinates"]') ?: [];
            if (! isset($outer[0])) {
                return ['type' => 'Polygon', 'coordinates' => []];
            }
            $rings = [$this->kmlCoordinates((string) $outer[0])];
            foreach ($polygon->xpath('./*[local-name()="innerBoundaryIs"]/*[local-name()="LinearRing"]/*[local-name()="coordinates"]') ?: [] as $inner) {
                $rings[] = $this->kmlCoordinates((string) $inner);
            }
            $polygons[] = $rings;
        }

        if ($polygons === []) {
            return null;
        }

        return count($polygons) === 1
            ? ['type' => 'Polygon', 'coordinates' => $polygons[0]]
            : ['type' => 'MultiPolygon', 'coordinates' => $polygons];
    }

    /** @return list<array<int, string>> Raw tuples; numeric checks happen with the GeoJSON path. */
    private function kmlCoordinates(string $coordinates): array
    {
        $points = [];
        foreach (preg_split('/\s+/', trim($coordinates)) ?: [] as $tuple) {
            if ($tuple !== '') {
                $points[] = explode(',', $tuple);
            }
        }

        return $points;
    }

    /** @return array<string, string> ExtendedData Data/value and SchemaData/SimpleData, plus the Placemark name. */
    private function kmlProperties(SimpleXMLElement $placemark): array
    {
        $properties = [];
        foreach ($placemark->xpath('./*[local-name()="ExtendedData"]/*[local-name()="Data"]') ?: [] as $data) {
            $value = $data->xpath('./*[local-name()="value"]') ?: [];
            $properties[] = [(string) ($data['name'] ?? ''), isset($value[0]) ? (string) $value[0] : ''];
        }
        foreach ($placemark->xpath('./*[local-name()="ExtendedData"]/*[local-name()="SchemaData"]/*[local-name()="SimpleData"]') ?: [] as $simple) {
            $properties[] = [(string) ($simple['name'] ?? ''), (string) $simple];
        }
        $name = $placemark->xpath('./*[local-name()="name"]') ?: [];
        if (isset($name[0])) {
            $properties[] = ['name', (string) $name[0]];
        }

        $keyed = [];
        foreach ($properties as [$key, $value]) {
            if ($key !== '' && ! array_key_exists($key, $keyed)) {
                $keyed[$key] = $value;
            }
        }

        return $keyed;
    }

    private function assertFeatureCount(int $count): void
    {
        if ($count > self::MAX_FEATURES) {
            throw new InvalidArgumentException('The map has '.number_format($count).' shapes; the limit is '.number_format(self::MAX_FEATURES).'. Split it into smaller files, for example by municipality.');
        }
        if ($count === 0) {
            throw new InvalidArgumentException('The file contains no map shapes.');
        }
    }

    /** @param  list<array{geometry: mixed, properties: array<mixed>}>  $candidates */
    private function build(array $candidates): array
    {
        $skipped = array_fill_keys(array_keys(self::SKIP_REASONS), 0);
        $accepted = [];
        $budget = 0;

        // Cheap structural checks first, so an oversized map is refused before any quadratic validation.
        foreach ($candidates as $candidate) {
            $shape = $this->shape($candidate['geometry']);
            if (is_string($shape)) {
                $skipped[$shape]++;

                continue;
            }
            $budget += $shape['vertices'] ** 2;
            $accepted[] = ['geometry' => $shape['geometry'], 'properties' => $candidate['properties']];
        }
        unset($candidates);

        if ($budget > self::VALIDATION_BUDGET) {
            throw new InvalidArgumentException('This map is too detailed to check in one upload. Simplify the shapes in your GIS software (for example to a 5 m tolerance) or split the map into smaller files.');
        }

        $features = [];
        $detected = [];
        foreach ($accepted as $candidate) {
            try {
                $geometry = $this->geometry->prepare($candidate['geometry'], false);
            } catch (InvalidArgumentException) {
                $skipped['invalid_geometry']++;

                continue;
            }
            $properties = $this->properties($candidate['properties'], $detected);
            $features[] = ['properties' => $properties, 'geometry' => $geometry, 'bounds' => $this->geometry->bounds($geometry)];
        }

        $skippedCount = array_sum($skipped);
        if ($features === []) {
            throw new InvalidArgumentException($this->noValidShapesMessage($skipped));
        }

        return [
            'features' => $features,
            'detected' => array_values(array_map(fn (string $key, array $samples): array => ['key' => $key, 'samples' => $samples], array_keys($detected), $detected)),
            'skipped' => $skipped,
            'skipped_count' => $skippedCount,
            'checksum' => hash('sha256', json_encode(array_map(
                fn (array $feature): array => [$feature['properties'], $feature['geometry']], $features
            ), JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION)),
        ];
    }

    /**
     * Polygon structure, numeric coordinates rounded to 7 decimals (about 1 cm) and inside the Philippines.
     *
     * @return array{geometry: array<string, mixed>, vertices: int}|string Skip reason when unusable
     */
    private function shape(mixed $geometry): array|string
    {
        $type = is_array($geometry) ? ($geometry['type'] ?? null) : null;
        if (! in_array($type, ['Polygon', 'MultiPolygon'], true)) {
            return 'not_polygon';
        }
        $coordinates = $geometry['coordinates'] ?? null;
        if (! is_array($coordinates) || $coordinates === []) {
            return 'invalid_geometry';
        }

        $polygons = [];
        $vertices = 0;
        foreach ($type === 'Polygon' ? [$coordinates] : $coordinates as $polygon) {
            if (! is_array($polygon) || $polygon === []) {
                return 'invalid_geometry';
            }
            $rings = [];
            foreach ($polygon as $ring) {
                if (! is_array($ring) || count($ring) < 3) {
                    return 'invalid_geometry';
                }
                $points = [];
                foreach ($ring as $point) {
                    if (! is_array($point) || ! isset($point[0], $point[1]) || ! is_numeric($point[0]) || ! is_numeric($point[1])) {
                        return 'invalid_geometry';
                    }
                    $lng = round((float) $point[0], 7);
                    $lat = round((float) $point[1], 7);
                    if (! is_finite($lng) || ! is_finite($lat)) {
                        return 'invalid_geometry';
                    }
                    if ($lng < self::BOUNDS['min_lng'] || $lng > self::BOUNDS['max_lng'] || $lat < self::BOUNDS['min_lat'] || $lat > self::BOUNDS['max_lat']) {
                        return 'outside_philippines';
                    }
                    $points[] = [$lng, $lat];
                }
                $vertices += count($points);
                if ($vertices > self::MAX_FEATURE_VERTICES) {
                    return 'too_detailed';
                }
                $rings[] = $points;
            }
            $polygons[] = $rings;
        }

        return [
            'geometry' => $type === 'Polygon' ? ['type' => 'Polygon', 'coordinates' => $polygons[0]] : ['type' => 'MultiPolygon', 'coordinates' => $polygons],
            'vertices' => $vertices,
        ];
    }

    /**
     * @param  array<mixed>  $raw
     * @param  array<string, list<string>>  $detected  Keys in first-seen order with up to three distinct sample values
     * @return array<string, string>
     */
    private function properties(array $raw, array &$detected): array
    {
        $properties = [];
        foreach ($raw as $key => $value) {
            if (count($properties) >= self::MAX_PROPERTIES) {
                break;
            }
            $key = self::cleanText((string) $key, self::MAX_KEY_LENGTH + 1);
            if ($key === null || mb_strlen($key) > self::MAX_KEY_LENGTH || array_key_exists($key, $properties)) {
                continue;
            }
            if (! array_key_exists($key, $detected) && count($detected) >= self::MAX_DETECTED_KEYS) {
                continue;
            }
            $text = self::cleanText($value);
            if ($text === null) {
                continue;
            }
            $properties[$key] = $text;
            $detected[$key] ??= [];
            if (count($detected[$key]) < 3 && ! in_array($text, $detected[$key], true)) {
                $detected[$key][] = $text;
            }
        }

        return $properties;
    }

    /** @param  array<string, int>  $skipped */
    private function noValidShapesMessage(array $skipped): string
    {
        $total = array_sum($skipped);
        if ($total > 0 && $skipped['outside_philippines'] === $total) {
            return 'No shape lies inside the Philippines. Export the map as WGS 84 longitude/latitude (EPSG:4326) and upload it again.';
        }
        if ($total > 0 && $skipped['not_polygon'] === $total) {
            return 'The file has no Polygon or MultiPolygon shapes. Points and lines cannot be used as soil map areas.';
        }

        return 'The file has no valid polygon shapes ('.self::describeSkipped($skipped).'). Check the map in your GIS software and upload it again.';
    }
}
