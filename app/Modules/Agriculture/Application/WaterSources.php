<?php

namespace App\Modules\Agriculture\Application;

use App\Models\User;
use App\Models\WaterSource;
use App\Support\AuditTrail;
use App\Support\ConcurrentWrite;
use App\Support\GeoGeometry;
use App\Support\MunicipalityAccess;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use JsonException;

/**
 * Registry of small-scale irrigation facilities and water sources (December 10, 2026).
 *
 * Writes are municipality-owned, stale-write protected and audited with
 * metadata only. Callers authorize with WaterSourcePolicy first; every query
 * here is additionally scoped through MunicipalityAccess.
 */
final class WaterSources
{
    /** Rough Philippine extent used to reject misplaced points and service areas. */
    public const BOUNDS = ['min_lat' => 4.0, 'max_lat' => 21.5, 'min_lng' => 116.0, 'max_lng' => 127.0];

    /** Stored service-area limit (manual drawing in the form is limited further). */
    public const MAX_SERVICE_AREA_VERTICES = 500;

    public const MAX_SERVICE_AREA_BYTES = 60000;

    /** Map layer bounds: sources per response, display points per ring and vertices per response. */
    public const MAP_LIMIT = 500;

    public const DISPLAY_RING_POINTS = 150;

    public const MAP_VERTEX_BUDGET = 40000;

    public const FILTERS = ['q', 'municipality_id', 'type', 'status', 'sort', 'per_page'];

    public function __construct(
        private MunicipalityAccess $access,
        private ConcurrentWrite $writes,
        private GeoGeometry $geometry
    ) {}

    /** Code may deploy before the additive migration; everything stays hidden until then. */
    public static function installed(): bool
    {
        return once(fn (): bool => Schema::hasTable('water_sources'));
    }

    /**
     * Scoped, filtered records. Filters only narrow the user's authorized scope.
     *
     * @param  array<string, mixed>  $filters
     */
    public function query(User $user, array $filters): Builder
    {
        $query = WaterSource::query();
        $this->access->applyOptionalFilter($query, $user, $filters['municipality_id'] ?? null);
        $search = mb_substr(trim((string) ($filters['q'] ?? '')), 0, 100);
        $type = (string) ($filters['type'] ?? '');
        $status = (string) ($filters['status'] ?? '');

        return $query
            ->when($search !== '', function (Builder $query) use ($search): void {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $query) => $query->where('name', 'like', $like)
                    ->orWhere('barangay', 'like', $like)
                    ->orWhere('managed_by', 'like', $like));
            })
            ->when(array_key_exists($type, WaterSource::TYPES), fn (Builder $query) => $query->where('type', $type))
            ->when(array_key_exists($status, WaterSource::STATUSES), fn (Builder $query) => $query->where('status', $status));
    }

    public function sorted(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'newest' => $query->latest('id'),
            'area' => $query->orderByRaw('service_area_ha IS NULL')->orderByDesc('service_area_ha')->orderBy('name'),
            'status' => $query->orderBy('status')->orderBy('name'),
            default => $query->orderBy('name')->orderBy('id'),
        };
    }

    /**
     * Counts by status and type plus the total mapped service area for one filtered query.
     *
     * @return array{total:int, mapped:int, area_ha:float, statuses:array<string,int>, types:array<string,int>}
     */
    public function summary(Builder $query): array
    {
        $totals = (clone $query)->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN service_area_ha IS NOT NULL THEN 1 ELSE 0 END) as mapped')
            ->selectRaw('COALESCE(SUM(service_area_ha), 0) as area_ha')
            ->first();
        $statuses = array_fill_keys(array_keys(WaterSource::STATUSES), 0);
        foreach ((clone $query)->toBase()->select('status')->selectRaw('COUNT(*) as total')->groupBy('status')->get() as $row) {
            if (array_key_exists((string) $row->status, $statuses)) {
                $statuses[(string) $row->status] = (int) $row->total;
            }
        }
        $types = [];
        foreach ((clone $query)->toBase()->select('type')->selectRaw('COUNT(*) as total')->groupBy('type')->orderByDesc('total')->get() as $row) {
            $types[(string) $row->type] = (int) $row->total;
        }

        return [
            'total' => (int) ($totals->total ?? 0),
            'mapped' => (int) ($totals->mapped ?? 0),
            'area_ha' => round((float) ($totals->area_ha ?? 0), 4),
            'statuses' => $statuses,
            'types' => $types,
        ];
    }

    /**
     * @param  array<string, mixed>  $attributes  validated fillable attributes
     */
    public function create(User $user, mixed $requestedMunicipalityId, array $attributes, mixed $serviceArea): WaterSource
    {
        $municipalityId = $this->access->resolveForWrite($user, $requestedMunicipalityId);
        $area = $this->prepareServiceArea($serviceArea);

        $source = $this->writes->transaction(function () use ($user, $municipalityId, $attributes, $area): WaterSource {
            $source = new WaterSource($attributes);
            $source->municipality_id = $municipalityId;
            $source->created_by = $user->getKey();
            $source->updated_by = $user->getKey();
            $this->applyServiceArea($source, $area);
            $source->save();

            return $source;
        });

        $this->audit('water_source_created', 'Agriculture office staff recorded a water source.', $user, $source);

        return $source;
    }

    /**
     * @param  array<string, mixed>  $attributes  validated fillable attributes
     */
    public function update(
        User $user,
        WaterSource $source,
        ?string $version,
        mixed $requestedMunicipalityId,
        array $attributes,
        mixed $serviceArea
    ): WaterSource {
        $municipalityId = $this->access->resolveForWrite($user, $requestedMunicipalityId);
        $area = $this->prepareServiceArea($serviceArea);
        $previousMunicipalityId = null;
        $changed = [];

        $source = $this->writes->execute(
            $source,
            $version,
            function (WaterSource $current) use ($user, $municipalityId, $attributes, $area, &$previousMunicipalityId, &$changed): WaterSource {
                // Ownership is checked again on the freshly locked row.
                if (! $user->canAccessMunicipality((int) $current->municipality_id)) {
                    throw new AuthorizationException('This water source is outside your account scope.');
                }
                $previousMunicipalityId = (int) $current->municipality_id;
                $current->fill($attributes);
                $current->municipality_id = $municipalityId;
                $this->applyServiceArea($current, $area);
                $changed = array_keys($current->getDirty());
                $current->updated_by = $user->getKey();
                $current->save();

                return $current;
            }
        );

        $this->audit('water_source_updated', 'Agriculture office staff updated a water source.', $user, $source, array_filter([
            'changed_fields' => array_values(array_diff($changed, ['updated_by'])),
            'previous_municipality_id' => $previousMunicipalityId !== (int) $source->municipality_id ? $previousMunicipalityId : null,
        ], fn ($value) => $value !== null));

        return $source;
    }

    public function delete(User $user, WaterSource $source): void
    {
        $deleted = $this->writes->locked($source, function (WaterSource $current) use ($user): WaterSource {
            if (! $user->canAccessMunicipality((int) $current->municipality_id)) {
                throw new AuthorizationException('This water source is outside your account scope.');
            }
            $current->delete();

            return $current;
        });

        $this->audit('water_source_deleted', 'Agriculture office staff removed a water source.', $user, $deleted);
    }

    /**
     * Validate a submitted GeoJSON Polygon/MultiPolygon service area.
     *
     * @return array{geometry: array<string, mixed>, area_ha: float, bounds: array{min_lat: float, max_lat: float, min_lng: float, max_lng: float}}|null
     */
    public function prepareServiceArea(mixed $input): ?array
    {
        if ($input === null || $input === '' || $input === []) {
            return null;
        }
        if (is_string($input)) {
            if (strlen($input) > self::MAX_SERVICE_AREA_BYTES) {
                $this->invalidArea('The service area is too large. Simplify it and try again.');
            }
            try {
                $input = json_decode($input, true, 32, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                $this->invalidArea('The service area could not be read. Clear it and draw it again.');
            }
        }
        if (! is_array($input)) {
            $this->invalidArea('The service area could not be read. Clear it and draw it again.');
        }
        // Accept a GeoJSON Feature wrapper from imported data as well as a bare geometry.
        if (($input['type'] ?? null) === 'Feature' && is_array($input['geometry'] ?? null)) {
            $input = $input['geometry'];
        }

        // Count before the ring checks, whose cost grows with the square of the point count.
        $positions = $this->countPositions($input['coordinates'] ?? null);
        if ($positions > self::MAX_SERVICE_AREA_VERTICES * 2) {
            $this->invalidArea('The service area has '.$positions.' points; the maximum is '.self::MAX_SERVICE_AREA_VERTICES.'. Simplify it and try again.');
        }

        try {
            $geometry = $this->geometry->prepare($input, false);
        } catch (InvalidArgumentException $exception) {
            $this->invalidArea($exception->getMessage());
        }
        $vertices = $this->geometry->vertexCount($geometry);
        if ($vertices > self::MAX_SERVICE_AREA_VERTICES) {
            $this->invalidArea('The service area has '.$vertices.' points; the maximum is '.self::MAX_SERVICE_AREA_VERTICES.'. Simplify it and try again.');
        }
        $bounds = $this->geometry->bounds($geometry);
        if ($bounds['min_lat'] < self::BOUNDS['min_lat'] || $bounds['max_lat'] > self::BOUNDS['max_lat']
            || $bounds['min_lng'] < self::BOUNDS['min_lng'] || $bounds['max_lng'] > self::BOUNDS['max_lng']) {
            $this->invalidArea('The service area must be inside the Philippines.');
        }

        return [
            'geometry' => $geometry,
            'area_ha' => round($this->geometry->areaHectares($geometry), 4),
            'bounds' => array_map(fn (float $value): float => round($value, 7), $bounds),
        ];
    }

    private function countPositions(mixed $coordinates): int
    {
        if (! is_array($coordinates) || $coordinates === []) {
            return 0;
        }

        return is_array(reset($coordinates)) ? array_sum(array_map(fn (mixed $part): int => $this->countPositions($part), $coordinates)) : 1;
    }

    /**
     * Bounded map payload for the parcel map layer.
     *
     * @param  array<int, int>  $municipalityIds  already-authorized workspace municipalities
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function mapLayer(User $user, array $municipalityIds, array $filters = []): array
    {
        $query = $this->query($user, array_intersect_key($filters, array_flip(['type', 'status'])))
            ->whereIn('municipality_id', array_map('intval', $municipalityIds));
        $total = (clone $query)->count();
        $rows = $query->with('municipality:id,name')->orderBy('name')->orderBy('id')->limit(self::MAP_LIMIT)
            ->get(['id', 'municipality_id', 'name', 'type', 'status', 'barangay', 'latitude', 'longitude', 'service_area', 'service_area_ha']);

        $budget = self::MAP_VERTEX_BUDGET;
        $areasTruncated = false;
        $sources = $rows->map(function (WaterSource $source) use (&$budget, &$areasTruncated): array {
            $polygons = is_array($source->service_area) ? $this->displayPolygons($source->service_area) : [];
            $points = array_sum(array_map(fn (array $polygon): int => array_sum(array_map('count', $polygon)), $polygons));
            if ($points > $budget) {
                $polygons = [];
                $areasTruncated = $areasTruncated || $source->service_area !== null;
            }
            $budget -= $points > $budget ? 0 : $points;

            return [
                'id' => (int) $source->id,
                'name' => (string) $source->name,
                'type' => (string) $source->type,
                'type_label' => $source->type_label,
                'status' => (string) $source->status,
                'status_label' => $source->status_label,
                'serving' => $source->is_serving,
                'barangay' => $source->barangay,
                'municipality' => $source->municipality?->name,
                'lat' => round((float) $source->latitude, 7),
                'lng' => round((float) $source->longitude, 7),
                'service_area_ha' => $source->service_area_ha === null ? null : round((float) $source->service_area_ha, 2),
                'service_area' => $polygons,
            ];
        })->values()->all();

        return [
            'sources' => $sources,
            'total' => $total,
            'returned' => count($sources),
            'truncated' => $total > count($sources),
            'areas_truncated' => $areasTruncated,
            'limit' => self::MAP_LIMIT,
        ];
    }

    /**
     * Display-only geometry: [lat, lng] pairs rounded to ~0.1 m, open rings and at
     * most DISPLAY_RING_POINTS per ring. The stored geometry is never changed.
     *
     * @param  array<string, mixed>  $geometry
     * @return list<list<list<array{0: float, 1: float}>>>
     */
    private function displayPolygons(array $geometry): array
    {
        $type = $geometry['type'] ?? null;
        $coordinates = $geometry['coordinates'] ?? null;
        if (! in_array($type, ['Polygon', 'MultiPolygon'], true) || ! is_array($coordinates)) {
            return [];
        }
        $polygons = [];
        foreach ($type === 'Polygon' ? [$coordinates] : $coordinates as $polygon) {
            $rings = [];
            foreach (is_array($polygon) ? $polygon : [] as $ring) {
                $points = [];
                foreach (is_array($ring) ? $ring : [] as $point) {
                    if (is_array($point) && is_numeric($point[0] ?? null) && is_numeric($point[1] ?? null)) {
                        $points[] = [round((float) $point[1], 6), round((float) $point[0], 6)];
                    }
                }
                if (count($points) > 1 && $points[0] === $points[count($points) - 1]) {
                    array_pop($points);
                }
                if (count($points) > self::DISPLAY_RING_POINTS) {
                    $step = (int) ceil(count($points) / self::DISPLAY_RING_POINTS);
                    $points = array_values(array_filter($points, fn ($point, int $index): bool => $index % $step === 0, ARRAY_FILTER_USE_BOTH));
                }
                if (count($points) >= 3) {
                    $rings[] = $points;
                }
            }
            if ($rings !== []) {
                $polygons[] = $rings;
            }
        }

        return $polygons;
    }

    /** @param  array<string, mixed>|null  $area */
    private function applyServiceArea(WaterSource $source, ?array $area): void
    {
        $source->service_area = $area['geometry'] ?? null;
        $source->service_area_ha = $area['area_ha'] ?? null;
        $source->service_area_min_lat = $area['bounds']['min_lat'] ?? null;
        $source->service_area_max_lat = $area['bounds']['max_lat'] ?? null;
        $source->service_area_min_lng = $area['bounds']['min_lng'] ?? null;
        $source->service_area_max_lng = $area['bounds']['max_lng'] ?? null;
    }

    /** @param  array<string, mixed>  $extra  identifiers and field names only, never values */
    private function audit(string $event, string $description, User $user, WaterSource $source, array $extra = []): void
    {
        AuditTrail::record($event, 'Water sources', $description, [
            'actor' => $user,
            'auditable' => $source,
            'municipality_id' => (int) $source->municipality_id,
            'metadata' => [
                'water_source_id' => (int) $source->getKey(),
                'municipality_id' => (int) $source->municipality_id,
                'type' => (string) $source->type,
                'status' => (string) $source->status,
                'has_service_area' => $source->service_area !== null,
            ] + $extra,
        ]);
    }

    private function invalidArea(string $message): never
    {
        throw ValidationException::withMessages(['service_area' => $message]);
    }
}
