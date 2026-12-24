<?php

namespace App\Modules\Land\Application;

use App\Models\FarmPlot;
use App\Models\SoilReferenceFeature;
use App\Models\SoilReferenceLayer;
use App\Models\User;
use App\Support\GeoGeometry;
use App\Support\PointInPolygon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Throwable;

/**
 * What the active soil and land-suitability maps of a parcel's own province show
 * at a point inside the parcel. Values are presented as written in the source;
 * texture, pH and drainage are compared with a field reading only when both sides
 * are clearly comparable. Map values never replace field measurements.
 */
final class SoilReferenceLookup
{
    public const PH_TOLERANCE = 0.5;

    private const CACHE_SECONDS = 21600;

    private const CANDIDATES_PER_LAYER = 25;

    /** Above this many points the parcel's own vertex average is used instead of quadratic validation. */
    private const MAX_VALIDATED_PARCEL_POINTS = 500;

    private const SOIL_FIELDS = ['soil_series', 'soil_texture', 'soil_ph', 'drainage'];

    private const SUITABILITY_FIELDS = ['suitability_rice' => 'Rice', 'suitability_corn' => 'Corn',
        'suitability_mungbean' => 'Mungbean', 'suitability' => 'General class'];

    /** USDA texture classes mapped to the field-check choices; moderately fine loams have no single choice. */
    private const TEXTURES = [
        'sand' => 'sandy', 'sands' => 'sandy', 'coarse sand' => 'sandy', 'fine sand' => 'sandy', 'loamy sand' => 'sandy',
        'loamy fine sand' => 'sandy', 'sandy' => 'sandy',
        'loam' => 'loamy', 'sandy loam' => 'loamy', 'fine sandy loam' => 'loamy', 'silt loam' => 'loamy', 'silt' => 'loamy',
        'loamy' => 'loamy',
        'clay' => 'clayey', 'silty clay' => 'clayey', 'sandy clay' => 'clayey', 'heavy clay' => 'clayey', 'clayey' => 'clayey',
        'clay loam' => null, 'silty clay loam' => null, 'sandy clay loam' => null,
    ];

    private const TEXTURE_CODES = ['s' => 'sandy', 'ls' => 'sandy', 'sl' => 'loamy', 'l' => 'loamy', 'sil' => 'loamy',
        'si' => 'loamy', 'c' => 'clayey', 'sic' => 'clayey', 'sc' => 'clayey'];

    private const DRAINAGE = [
        'good' => 'good', 'well drained' => 'good',
        'moderate' => 'moderate', 'moderately well drained' => 'moderate', 'moderately drained' => 'moderate',
        'poor' => 'poor', 'poorly drained' => 'poor', 'very poorly drained' => 'poor',
    ];

    private const CHOICE_LABELS = ['sandy' => 'Sandy', 'loamy' => 'Loamy', 'clayey' => 'Clayey',
        'good' => 'Good', 'moderate' => 'Moderate', 'poor' => 'Poor'];

    public function __construct(private GeoGeometry $geometry) {}

    /**
     * Null when the feature is not installed, the user cannot view the parcel, or its
     * province has no active map (the panel then renders nothing).
     *
     * @param  array<string, mixed>|null  $assessment  Presented latest field check for the selected season
     * @return array{status: string, matches: list<array<string, mixed>>, field: array<string, mixed>|null}|null
     */
    public function forPlot(User $user, FarmPlot $plot, ?array $assessment = null): ?array
    {
        if (! SoilReferenceLayers::installed() || ! Gate::forUser($user)->allows('view', $plot)) {
            return null;
        }

        try {
            $plot->loadMissing('farmer.municipality');
            $provinceId = (int) ($plot->farmer?->municipality?->province_id ?? 0);
            if ($provinceId <= 0) {
                return null;
            }
            $layers = SoilReferenceLayer::query()->where('province_id', $provinceId)->where('is_active', true)
                ->orderByDesc('id')->limit(SoilReferenceLayers::MAX_ACTIVE_PER_PROVINCE)
                ->get(['id', 'province_id', 'name', 'kind', 'source_agency', 'source_title', 'source_date', 'license_note', 'mapping', 'checksum', 'created_at']);
            if ($layers->isEmpty()) {
                return null;
            }

            $field = $this->fieldReading($assessment);
            // Only feature IDs are cached: the mapping is read fresh, and the key is bound to the province.
            $located = Cache::remember($this->cacheKey($provinceId, $plot, $layers), self::CACHE_SECONDS,
                fn (): array => $this->locate($plot, $layers));
            if ($located['point'] === null) {
                return ['status' => 'no_boundary', 'matches' => [], 'field' => $field];
            }

            $ids = array_values(array_filter(array_map('intval', $located['features'])));
            $features = $ids === [] ? collect() : SoilReferenceFeature::query()->whereIn('id', $ids)
                ->get(['id', 'soil_reference_layer_id', 'properties'])->keyBy('id');
            $matches = [];
            foreach ($layers as $layer) {
                $feature = $features->get((int) ($located['features'][$layer->id] ?? 0));
                if ($feature !== null && (int) $feature->soil_reference_layer_id === (int) $layer->id) {
                    $matches[] = $this->present($layer, is_array($feature->properties) ? $feature->properties : [], $field);
                }
            }

            return ['status' => $matches === [] ? 'no_match' : 'matched', 'matches' => $matches, 'field' => $field];
        } catch (Throwable $exception) {
            // Best-effort reference panel: report the failure, keep the parcel page usable.
            report($exception);

            return ['status' => 'unavailable', 'matches' => [], 'field' => null];
        }
    }

    public static function normalizeTexture(?string $value): ?string
    {
        $text = self::simplify($value);
        if ($text === '') {
            return null;
        }
        if (isset(self::TEXTURE_CODES[$text])) {
            return self::TEXTURE_CODES[$text];
        }
        if (array_key_exists($text, self::TEXTURES)) {
            return self::TEXTURES[$text];
        }
        // A soil series name that ends with its texture class, e.g. "San Manuel silt loam". Longest class first.
        $classes = array_keys(self::TEXTURES);
        usort($classes, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        foreach ($classes as $class) {
            if (str_ends_with($text, ' '.$class)) {
                return self::TEXTURES[$class];
            }
        }

        return null;
    }

    public static function normalizePh(?string $value): ?float
    {
        $text = trim((string) $value);

        return is_numeric($text) && is_finite((float) $text) && (float) $text >= 0 && (float) $text <= 14 ? (float) $text : null;
    }

    public static function normalizeDrainage(?string $value): ?string
    {
        return self::DRAINAGE[self::simplify($value)] ?? null;
    }

    private static function simplify(?string $value): string
    {
        return trim((string) preg_replace('/[\s_\-\/,;]+/u', ' ', mb_strtolower(trim((string) $value))));
    }

    /** @param  Collection<int, SoilReferenceLayer>  $layers */
    private function cacheKey(int $provinceId, FarmPlot $plot, Collection $layers): string
    {
        $versions = $layers->map(fn (SoilReferenceLayer $layer): string => $layer->id.':'.$layer->checksum.':'.$layer->created_at?->getTimestamp())->implode('|');

        return 'soil-reference:v1:'.$provinceId.':'.hash('sha256', json_encode($plot->polygon_json)).':'.hash('sha256', $versions);
    }

    /**
     * @param  Collection<int, SoilReferenceLayer>  $layers
     * @return array{point: array{0: float, 1: float}|null, features: array<int, int|null>}
     */
    private function locate(FarmPlot $plot, Collection $layers): array
    {
        $point = $this->point($plot);
        $features = [];
        if ($point === null) {
            return ['point' => null, 'features' => []];
        }

        [$lat, $lng] = $point;
        foreach ($layers as $layer) {
            $features[$layer->id] = null;
            $candidates = SoilReferenceFeature::query()->where('soil_reference_layer_id', $layer->id)
                ->where('min_lat', '<=', $lat)->where('max_lat', '>=', $lat)
                ->where('min_lng', '<=', $lng)->where('max_lng', '>=', $lng)
                ->orderBy('id')->limit(self::CANDIDATES_PER_LAYER)->get(['id', 'geometry']);
            foreach ($candidates as $candidate) {
                if (is_array($candidate->geometry) && PointInPolygon::contains($candidate->geometry, $lat, $lng)) {
                    $features[$layer->id] = (int) $candidate->id;
                    break;
                }
            }
        }

        return ['point' => $point, 'features' => $features];
    }

    /** @return array{0: float, 1: float}|null A point inside the saved parcel boundary */
    private function point(FarmPlot $plot): ?array
    {
        $ring = $plot->polygon_json;
        if (! is_array($ring) || count($ring) < 3) {
            return null;
        }

        if (count($ring) <= self::MAX_VALIDATED_PARCEL_POINTS) {
            try {
                $geometry = $this->geometry->fromLatLngRing($ring, false);
                $label = $this->geometry->labelPosition($geometry);

                return $label !== null ? [(float) $label['lat'], (float) $label['lng']] : $this->geometry->centroid($geometry);
            } catch (InvalidArgumentException) {
                // An irregular saved boundary falls back to the average of its points below.
            }
        }

        $lats = [];
        $lngs = [];
        foreach ($ring as $vertex) {
            if (is_array($vertex) && is_numeric($vertex['lat'] ?? null) && is_numeric($vertex['lng'] ?? null)) {
                $lats[] = (float) $vertex['lat'];
                $lngs[] = (float) $vertex['lng'];
            }
        }

        return count($lats) >= 3 ? [array_sum($lats) / count($lats), array_sum($lngs) / count($lngs)] : null;
    }

    /**
     * @param  array<string, mixed>|null  $assessment
     * @return array{soil_ph: float|null, soil_texture: string|null, drainage: string|null, observed_on: string|null}|null
     */
    private function fieldReading(?array $assessment): ?array
    {
        if (! is_array($assessment) || ($assessment['context_current'] ?? false) !== true) {
            return null;
        }
        $ph = $assessment['soil_ph'] ?? null;
        $reading = [
            'soil_ph' => is_numeric($ph) && (float) $ph >= 0 && (float) $ph <= 14 ? (float) $ph : null,
            'soil_texture' => in_array($assessment['soil_texture'] ?? null, ['sandy', 'loamy', 'clayey'], true) ? $assessment['soil_texture'] : null,
            'drainage' => in_array($assessment['drainage'] ?? null, ['good', 'moderate', 'poor'], true) ? $assessment['drainage'] : null,
        ];
        if (array_filter($reading, fn ($value) => $value !== null) === []) {
            return null;
        }
        $date = $assessment['soil_observed_on'] ?? $assessment['observed_on'] ?? null;
        $reading['observed_on'] = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) ? $date : null;

        return $reading;
    }

    /**
     * @param  array<string, mixed>  $properties
     * @param  array<string, mixed>|null  $field
     * @return array<string, mixed>
     */
    private function present(SoilReferenceLayer $layer, array $properties, ?array $field): array
    {
        $mapping = is_array($layer->mapping) ? $layer->mapping : [];
        $value = function (string $key) use ($mapping, $properties): ?string {
            $source = $mapping[$key] ?? null;
            $raw = (is_string($source) || is_int($source)) && array_key_exists($source, $properties) ? $properties[$source] : null;

            return is_scalar($raw) && trim((string) $raw) !== '' ? (string) $raw : null;
        };

        $soil = [];
        foreach (self::SOIL_FIELDS as $key) {
            $text = $value($key);
            if ($text !== null) {
                $soil[] = ['key' => $key, 'label' => SoilReferenceLayers::FIELDS[$key], 'value' => $text,
                    'comparison' => $this->compare($key, $text, $field)];
            }
        }
        $suitability = [];
        foreach (self::SUITABILITY_FIELDS as $key => $label) {
            $text = $value($key);
            if ($text !== null) {
                $suitability[] = ['key' => $key, 'label' => $label, 'value' => $text];
            }
        }

        return [
            'layer' => [
                'name' => (string) $layer->name, 'kind' => $layer->kindLabel(),
                'source_agency' => (string) $layer->source_agency, 'source_title' => (string) $layer->source_title,
                'source_date' => $layer->source_date ? CarbonImmutable::parse($layer->source_date)->format('M j, Y') : null,
                'license_note' => $layer->license_note,
            ],
            'soil' => $soil,
            'suitability' => $suitability,
            'attributes' => $properties,
        ];
    }

    /**
     * @param  array<string, mixed>|null  $field
     * @return array{status: string, label: string, field_value: string, field_date: string|null}|null
     */
    private function compare(string $key, string $mapped, ?array $field): ?array
    {
        if ($field === null || ! in_array($key, ['soil_texture', 'soil_ph', 'drainage'], true) || $field[$key] === null) {
            return null;
        }

        if ($key === 'soil_ph') {
            $map = self::normalizePh($mapped);
            if ($map === null) {
                return null;
            }
            $matches = abs($map - (float) $field['soil_ph']) <= self::PH_TOLERANCE;
            $fieldValue = 'pH '.rtrim(rtrim(number_format((float) $field['soil_ph'], 2, '.', ''), '0'), '.');
        } else {
            $map = $key === 'soil_texture' ? self::normalizeTexture($mapped) : self::normalizeDrainage($mapped);
            if ($map === null) {
                return null;
            }
            $matches = $map === $field[$key];
            $fieldValue = self::CHOICE_LABELS[$field[$key]] ?? (string) $field[$key];
        }

        return [
            'status' => $matches ? 'matches' : 'differs',
            'label' => $matches
                ? ($key === 'soil_ph' ? 'Matches field reading (within '.self::PH_TOLERANCE.' pH)' : 'Matches field reading')
                : 'Differs from field reading — verify in the field',
            'field_value' => $fieldValue,
            'field_date' => $field['observed_on'] ? CarbonImmutable::parse($field['observed_on'])->format('M j, Y') : null,
        ];
    }
}
