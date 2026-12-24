<?php

namespace App\Modules\Agriculture\Application;

use App\Models\FarmPlot;
use App\Models\Municipality;
use App\Models\User;
use App\Models\WaterSource;
use App\Support\GeoGeometry;
use App\Support\MunicipalityAccess;
use App\Support\PointInPolygon;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Throwable;

/**
 * Which recorded irrigation service areas cover one already-authorized parcel.
 *
 * The parcel is represented by one interior point. Service areas from the
 * parcel's own municipality and the other municipalities of its province are
 * bounding-box prefiltered in SQL, then checked exactly. Details of facilities
 * in municipalities the viewer cannot access are never returned; they are only
 * counted as "a recorded facility in a neighbouring LGU".
 */
final class WaterAccessLookup
{
    public const CANDIDATE_LIMIT = 200;

    public function __construct(private MunicipalityAccess $access, private GeoGeometry $geometry) {}

    /**
     * @return array{point: array{lat: float, lng: float}|null, covering: list<array<string, mixed>>, neighbouring: int, can_create: bool}|null
     */
    public function forPlot(User $viewer, FarmPlot $plot): ?array
    {
        if (! WaterSources::installed() || ! Gate::forUser($viewer)->allows('viewAny', WaterSource::class)) {
            return null;
        }
        $plot->loadMissing('farmer:id,municipality_id');
        $municipalityId = (int) ($plot->farmer?->municipality_id ?? 0);
        $point = $this->parcelPoint($plot);
        $result = ['point' => $point, 'covering' => [], 'neighbouring' => 0,
            'can_create' => Gate::forUser($viewer)->allows('create', WaterSource::class)];
        if ($municipalityId <= 0 || $point === null) {
            return $result;
        }

        $provinceId = Municipality::query()->whereKey($municipalityId)->value('province_id');
        $municipalityIds = $provinceId
            ? Municipality::query()->where('province_id', $provinceId)->pluck('id')->map(fn ($id): int => (int) $id)->all()
            : [$municipalityId];
        $candidates = WaterSource::query()
            ->whereIn('municipality_id', $municipalityIds)
            ->whereNotNull('service_area_min_lat')
            ->where('service_area_min_lat', '<=', $point['lat'])->where('service_area_max_lat', '>=', $point['lat'])
            ->where('service_area_min_lng', '<=', $point['lng'])->where('service_area_max_lng', '>=', $point['lng'])
            ->orderBy('id')->limit(self::CANDIDATE_LIMIT)
            ->get(['id', 'municipality_id', 'name', 'type', 'status', 'barangay', 'service_area', 'service_area_ha']);
        $covering = $candidates->filter(fn (WaterSource $source): bool => $this->covers($source, $point))->values();
        if ($covering->isEmpty()) {
            return $result;
        }

        $visibleMunicipalities = $this->access->scopeMunicipalities(Municipality::query(), $viewer)
            ->whereIn('municipalities.id', $covering->pluck('municipality_id')->unique()->all())
            ->pluck('municipalities.name', 'municipalities.id');
        foreach ($covering as $source) {
            if (! $visibleMunicipalities->has($source->municipality_id)) {
                $result['neighbouring']++;

                continue;
            }
            $result['covering'][] = [
                'id' => (int) $source->id,
                'name' => (string) $source->name,
                'type_label' => $source->type_label,
                'status' => (string) $source->status,
                'status_label' => $source->status_label,
                'serving' => $source->is_serving,
                'barangay' => $source->barangay,
                'service_area_ha' => $source->service_area_ha,
                'municipality' => (int) $source->municipality_id === $municipalityId ? null : $visibleMunicipalities->get($source->municipality_id),
            ];
        }

        return $result;
    }

    /** @return array{lat: float, lng: float}|null */
    private function parcelPoint(FarmPlot $plot): ?array
    {
        $ring = $plot->polygon_json;
        if (is_array($ring) && count($ring) >= 3) {
            try {
                $geometry = $this->geometry->fromLatLngRing($ring, false);
                $point = $this->geometry->labelPosition($geometry);
                if ($point === null) {
                    [$lat, $lng] = $this->geometry->centroid($geometry);
                    $point = ['lat' => $lat, 'lng' => $lng];
                }

                return $point;
            } catch (InvalidArgumentException) {
                // Fall back to the stored centroid of a legacy boundary.
            }
        }

        return is_numeric($plot->centroid_lat) && is_numeric($plot->centroid_lng)
            ? ['lat' => (float) $plot->centroid_lat, 'lng' => (float) $plot->centroid_lng]
            : null;
    }

    /** @param  array{lat: float, lng: float}  $point */
    private function covers(WaterSource $source, array $point): bool
    {
        if (! is_array($source->service_area)) {
            return false;
        }
        try {
            return PointInPolygon::contains($source->service_area, $point['lat'], $point['lng']);
        } catch (Throwable $exception) {
            // Saved areas are validated on write; a malformed row is reported and
            // skipped instead of breaking the parcel page.
            report($exception);

            return false;
        }
    }
}
