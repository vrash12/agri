<?php

namespace App\Modules\Land\Application;

use App\Models\FarmPlot;
use App\Models\User;
use App\Support\GeoGeometry;
use App\Support\MunicipalityAccess;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/**
 * Local inter-parcel overlap and duplicate-claim audit for a bounded batch of
 * loaded parcels. Uses saved boundaries only; never transmits geometry or PII.
 *
 * Every target parcel is checked against other valid saved parcels inside the
 * same municipality and authorized workspace scope. Adjacent parcels sharing an
 * edge or corner produce zero overlap area and are never flagged.
 */
final class ParcelOverlapAudit
{
    public const BATCH = 200;

    /** Minimum overlap percent of the smaller parcel to flag a boundary conflict. */
    public const MIN_OVERLAP_PERCENT = 5.0;

    /** Minimum absolute overlap in square metres to ignore sub-sliver rounding noise. */
    public const MIN_OVERLAP_SQM = 10.0;

    /** Large absolute overlap (0.05 ha) is flagged even on very large parcels. */
    public const LARGE_OVERLAP_SQM = 500.0;

    /** Upper bound on candidate parcels loaded per municipality for one live check. */
    public const MAX_CANDIDATES_PER_MUNICIPALITY = 5000;

    /** Grid cell width in degrees (~550 m at Philippine latitudes) for fast AABB bucketing. */
    private const GRID_CELL_DEGREES = 0.005;

    private const MAX_GRID_CELLS_PER_PLOT = 64;

    private const MAX_TRIANGULATE_VERTICES = 200;

    private const MAX_PEERS = 5;

    private const EPSILON = 1e-9;

    public function __construct(private MunicipalityAccess $access, private GeoGeometry $geometry) {}

    /**
     * Audit up to 200 loaded parcel IDs against same-municipality saved parcels.
     *
     * @param  list<int>  $municipalityIds  validated workspace municipalities
     * @param  list<int>  $plotIds
     * @return array<string, mixed>
     */
    public function audit(User $user, array $municipalityIds, array $plotIds, float $minPercent = self::MIN_OVERLAP_PERCENT): array
    {
        Gate::forUser($user)->authorize('viewAny', FarmPlot::class);
        $minPercent = max(0.1, min(100.0, $minPercent));
        $plotIds = array_slice(array_values(array_unique(array_map('intval', $plotIds))), 0, self::BATCH);

        if ($plotIds === [] || $municipalityIds === []) {
            return $this->emptyResult($minPercent);
        }

        $targets = FarmPlot::query()->whereIn('id', $plotIds)
            ->whereHas('farmer', function ($query) use ($user, $municipalityIds): void {
                $this->access->scope($query, $user, 'farmers.municipality_id');
                $query->whereIn('farmers.municipality_id', $municipalityIds);
            })
            ->with('farmer:id,municipality_id')
            ->get(['id', 'farmer_id', 'area_ha', 'polygon_json']);

        if ($targets->isEmpty()) {
            return $this->emptyResult($minPercent);
        }

        // Group prepared target parcels by municipality so comparisons never cross LGUs.
        $preparedTargetsByMuni = [];
        $skippedInvalid = 0;
        foreach ($targets as $plot) {
            $muniId = (int) $plot->farmer->municipality_id;
            $prepared = $this->preparePlot($plot, $muniId);
            if ($prepared === null) {
                $skippedInvalid++;

                continue;
            }
            $preparedTargetsByMuni[$muniId][$prepared['id']] = $prepared;
        }

        $flagged = [];
        $counts = ['other_farmer' => 0, 'same_farmer' => 0, 'total' => 0];
        $truncated = false;
        $checked = $targets->count();

        foreach ($preparedTargetsByMuni as $muniId => $muniTargets) {
            $candidateRows = FarmPlot::query()
                ->whereHas('farmer', function ($query) use ($user, $muniId): void {
                    $this->access->scope($query, $user, 'farmers.municipality_id');
                    $query->where('farmers.municipality_id', $muniId);
                })
                ->whereNotNull('polygon_json')
                ->orderBy('id')
                ->limit(self::MAX_CANDIDATES_PER_MUNICIPALITY + 1)
                ->get(['id', 'farmer_id', 'area_ha', 'polygon_json']);

            if ($candidateRows->count() > self::MAX_CANDIDATES_PER_MUNICIPALITY) {
                $truncated = true;
                $candidateRows = $candidateRows->slice(0, self::MAX_CANDIDATES_PER_MUNICIPALITY);
            }

            $candidates = [];
            foreach ($muniTargets as $id => $preparedTarget) {
                $candidates[$id] = $preparedTarget;
            }
            // Ring validation is quadratic, so only parcels whose box touches a target are prepared.
            [$targetGrid, $oversizedTargets] = $this->buildGrid($muniTargets);
            foreach ($candidateRows as $row) {
                $id = (int) $row->id;
                if (isset($candidates[$id]) || ! $this->touchesTarget($row->polygon_json, $muniTargets, $targetGrid, $oversizedTargets)) {
                    continue;
                }
                $prepared = $this->preparePlot($row, $muniId);
                if ($prepared !== null) {
                    $candidates[$id] = $prepared;
                }
            }

            [$grid, $oversized] = $this->buildGrid($candidates);

            foreach ($muniTargets as $targetId => $target) {
                $peerIds = $this->nearbyCandidateIds($target, $grid, $oversized);
                $peers = [];
                $otherCount = 0;
                $sameCount = 0;
                $maxPct = 0.0;
                $totalHa = 0.0;
                $unmeasured = 0;

                foreach ($peerIds as $candidateId) {
                    if ($candidateId === $targetId || ! isset($candidates[$candidateId])) {
                        continue;
                    }
                    $candidate = $candidates[$candidateId];
                    if (! $this->boundsOverlap($target['bounds'], $candidate['bounds'])) {
                        continue;
                    }

                    $measurement = $this->measureOverlap($target, $candidate);
                    if ($measurement === null) {
                        continue;
                    }

                    [$overlapSqm, $overlapPct] = $measurement;
                    if ($overlapSqm !== null && ! $this->meetsThreshold($overlapSqm, $overlapPct, $minPercent)) {
                        continue;
                    }

                    $relation = $target['farmer_id'] === $candidate['farmer_id'] ? 'same_farmer' : 'other_farmer';
                    if ($relation === 'other_farmer') {
                        $otherCount++;
                    } else {
                        $sameCount++;
                    }

                    // An overlap that could not be sized is reported without invented figures.
                    $overlapHa = $overlapSqm === null ? null : round($overlapSqm / 10000.0, 4);
                    $roundedPct = $overlapPct === null ? null : round($overlapPct, 1);
                    $unmeasured += $overlapSqm === null ? 1 : 0;
                    $maxPct = max($maxPct, $roundedPct ?? 0.0);
                    $totalHa += ($overlapSqm ?? 0.0) / 10000.0;
                    $peers[] = [
                        'plot_id' => $candidateId,
                        'relation' => $relation,
                        'overlap_ha' => $overlapHa,
                        'overlap_pct' => $roundedPct,
                    ];
                }

                if ($peers === []) {
                    continue;
                }

                usort($peers, static function (array $a, array $b): int {
                    if ($a['relation'] !== $b['relation']) {
                        return $a['relation'] === 'other_farmer' ? -1 : 1;
                    }

                    return $b['overlap_pct'] <=> $a['overlap_pct'] ?: ($a['plot_id'] <=> $b['plot_id']);
                });

                $kind = $otherCount > 0 ? 'other_farmer' : 'same_farmer';
                $counts[$kind]++;
                $counts['total']++;

                $flagged[] = [
                    'plot_id' => $targetId,
                    'kind' => $kind,
                    'overlap_count' => count($peers),
                    'other_farmer_count' => $otherCount,
                    'same_farmer_count' => $sameCount,
                    'max_overlap_pct' => $unmeasured === count($peers) ? null : $maxPct,
                    'total_overlap_ha' => round($totalHa, 4),
                    'unmeasured_count' => $unmeasured,
                    'peers' => array_slice($peers, 0, self::MAX_PEERS),
                ];
            }
        }

        usort($flagged, static fn (array $a, array $b): int => $a['plot_id'] <=> $b['plot_id']);

        return [
            'checked' => $checked,
            'skipped_invalid' => $skippedInvalid,
            'truncated' => $truncated,
            'threshold_percent' => $minPercent,
            'flagged' => $flagged,
            'counts' => $counts,
            'limits' => 'Geometry overlap check from saved boundaries in the same municipality only. Shared edges are allowed. Verify boundaries on the ground before editing records or deciding eligibility.',
        ];
    }

    /**
     * Exact planar intersection area in square metres between two simple GeoJSON Polygon rings.
     *
     * @param  array<int, array{0:float,1:float}>  $ringA  closed [lng, lat] ring
     * @param  array<int, array{0:float,1:float}>  $ringB  closed [lng, lat] ring
     */
    public function intersectionAreaSquareMeters(array $ringA, array $ringB): float
    {
        $openA = array_slice($ringA, 0, -1);
        $openB = array_slice($ringB, 0, -1);
        if (count($openA) < 3 || count($openB) < 3) {
            return 0.0;
        }

        $latSum = 0.0;
        $lngSum = 0.0;
        $count = count($openA) + count($openB);
        foreach ($openA as $pt) {
            $lngSum += $pt[0];
            $latSum += $pt[1];
        }
        foreach ($openB as $pt) {
            $lngSum += $pt[0];
            $latSum += $pt[1];
        }
        $refLng = $lngSum / $count;
        $refLat = $latSum / $count;
        $scaleX = 111320.0 * cos(deg2rad($refLat));
        $scaleY = 110540.0;

        $projA = $this->ensureCcw(array_map(static fn (array $p): array => [($p[0] - $refLng) * $scaleX, ($p[1] - $refLat) * $scaleY], $openA));
        $projB = $this->ensureCcw(array_map(static fn (array $p): array => [($p[0] - $refLng) * $scaleX, ($p[1] - $refLat) * $scaleY], $openB));

        $trisA = $this->triangulate($projA);
        $trisB = $this->triangulate($projB);
        if ($trisA === [] || $trisB === []) {
            return 0.0;
        }

        $boxesB = array_map([$this, 'triangleBounds'], $trisB);
        $area = 0.0;

        foreach ($trisA as $triA) {
            $boxA = $this->triangleBounds($triA);
            foreach ($trisB as $idx => $triB) {
                $boxB = $boxesB[$idx];
                if ($boxA[2] <= $boxB[0] || $boxA[0] >= $boxB[2] || $boxA[3] <= $boxB[1] || $boxA[1] >= $boxB[3]) {
                    continue;
                }
                $area += $this->clipTriangleIntersectionArea($triA, $triB);
            }
        }

        return max(0.0, $area);
    }

    /** @return array<string, mixed> */
    private function emptyResult(float $minPercent): array
    {
        return [
            'checked' => 0,
            'skipped_invalid' => 0,
            'truncated' => false,
            'threshold_percent' => $minPercent,
            'flagged' => [],
            'counts' => ['other_farmer' => 0, 'same_farmer' => 0, 'total' => 0],
            'limits' => 'Geometry overlap check from saved boundaries in the same municipality only. Shared edges are allowed. Verify boundaries on the ground before editing records or deciding eligibility.',
        ];
    }

    /** @return array<string, mixed>|null */
    private function preparePlot(FarmPlot $plot, int $municipalityId): ?array
    {
        $raw = $plot->polygon_json;
        if (! is_array($raw) || count($raw) < 3) {
            return null;
        }
        try {
            $geom = $this->geometry->fromLatLngRing($raw, true);
        } catch (InvalidArgumentException) {
            return null;
        }
        $areaSqm = $this->geometry->areaHectares($geom) * 10000.0;
        if ($areaSqm < 1.0) {
            return null;
        }

        return [
            'id' => (int) $plot->id,
            'farmer_id' => (int) $plot->farmer_id,
            'municipality_id' => $municipalityId,
            'geometry' => $geom,
            'ring' => $geom['coordinates'][0],
            'bounds' => $this->geometry->bounds($geom),
            'area_sqm' => $areaSqm,
        ];
    }

    /**
     * Cheap bounding-box test on the raw saved ring, before any validation.
     *
     * @param  array<int, array<string, mixed>>  $targets
     * @param  array<string, list<int>>  $grid
     * @param  list<int>  $oversized
     */
    private function touchesTarget(mixed $raw, array $targets, array $grid, array $oversized): bool
    {
        if (! is_array($raw)) {
            return false;
        }
        $lats = array_filter(array_column($raw, 'lat'), 'is_numeric');
        $lngs = array_filter(array_column($raw, 'lng'), 'is_numeric');
        if (count($lats) < 3 || count($lngs) < 3) {
            return false;
        }
        $bounds = ['min_lat' => (float) min($lats), 'max_lat' => (float) max($lats), 'min_lng' => (float) min($lngs), 'max_lng' => (float) max($lngs)];
        foreach ($this->nearbyCandidateIds(['bounds' => $bounds], $grid, $oversized) as $id) {
            if ($this->boundsOverlap($bounds, $targets[$id]['bounds'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $candidates
     * @return array{0: array<string, list<int>>, 1: list<int>}
     */
    private function buildGrid(array $candidates): array
    {
        $grid = [];
        $oversized = [];

        foreach ($candidates as $id => $item) {
            $cells = $this->gridCells($item['bounds']);
            if ($cells === null) {
                $oversized[] = $id;

                continue;
            }
            foreach ($cells as $cell) {
                $grid[$cell][] = $id;
            }
        }

        return [$grid, $oversized];
    }

    /**
     * @param  array<string, mixed>  $target
     * @param  array<string, list<int>>  $grid
     * @param  list<int>  $oversized
     * @return list<int>
     */
    private function nearbyCandidateIds(array $target, array $grid, array $oversized): array
    {
        $cells = $this->gridCells($target['bounds']);
        if ($cells === null) {
            $all = [];
            foreach ($grid as $bucket) {
                foreach ($bucket as $id) {
                    $all[$id] = true;
                }
            }
            foreach ($oversized as $id) {
                $all[$id] = true;
            }

            return array_keys($all);
        }

        $seen = [];
        foreach ($cells as $cell) {
            foreach ($grid[$cell] ?? [] as $id) {
                $seen[$id] = true;
            }
        }
        foreach ($oversized as $id) {
            $seen[$id] = true;
        }

        return array_keys($seen);
    }

    /**
     * @param  array{min_lat:float,max_lat:float,min_lng:float,max_lng:float}  $bounds
     * @return list<string>|null null if the parcel spans too many cells
     */
    private function gridCells(array $bounds): ?array
    {
        $minX = (int) floor($bounds['min_lng'] / self::GRID_CELL_DEGREES);
        $maxX = (int) floor($bounds['max_lng'] / self::GRID_CELL_DEGREES);
        $minY = (int) floor($bounds['min_lat'] / self::GRID_CELL_DEGREES);
        $maxY = (int) floor($bounds['max_lat'] / self::GRID_CELL_DEGREES);

        $spanX = $maxX - $minX + 1;
        $spanY = $maxY - $minY + 1;
        if ($spanX <= 0 || $spanY <= 0 || ($spanX * $spanY) > self::MAX_GRID_CELLS_PER_PLOT) {
            return null;
        }

        $cells = [];
        for ($x = $minX; $x <= $maxX; $x++) {
            for ($y = $minY; $y <= $maxY; $y++) {
                $cells[] = $x.':'.$y;
            }
        }

        return $cells;
    }

    /**
     * @param  array{min_lat:float,max_lat:float,min_lng:float,max_lng:float}  $a
     * @param  array{min_lat:float,max_lat:float,min_lng:float,max_lng:float}  $b
     */
    private function boundsOverlap(array $a, array $b): bool
    {
        return ! ($a['max_lat'] <= $b['min_lat'] || $a['min_lat'] >= $b['max_lat']
            || $a['max_lng'] <= $b['min_lng'] || $a['min_lng'] >= $b['max_lng']);
    }

    /**
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     * @return array{0: float|null, 1: float|null}|null [overlap_sqm, overlap_pct_of_smaller]; nulls when found but not sized
     */
    private function measureOverlap(array $first, array $second): ?array
    {
        $smallerArea = min($first['area_sqm'], $second['area_sqm']);
        if ($smallerArea < 1.0) {
            return null;
        }

        if (count($first['ring']) - 1 <= self::MAX_TRIANGULATE_VERTICES
            && count($second['ring']) - 1 <= self::MAX_TRIANGULATE_VERTICES) {
            $overlapSqm = $this->intersectionAreaSquareMeters($first['ring'], $second['ring']);
            if ($overlapSqm <= 0.0) {
                return null;
            }
            $overlapSqm = min($overlapSqm, $smallerArea);
            $pct = min(100.0, ($overlapSqm / $smallerArea) * 100.0);

            return [$overlapSqm, $pct];
        }

        // Boundaries above the triangulation cap are only tested for an overlap, never sized.
        if (! $this->geometry->overlaps($first['geometry'], $second['geometry'])) {
            return null;
        }

        return [null, null];
    }

    private function meetsThreshold(float $overlapSqm, float $overlapPct, float $minPercent): bool
    {
        if ($overlapSqm < self::MIN_OVERLAP_SQM) {
            return false;
        }

        return $overlapPct >= $minPercent || $overlapSqm >= self::LARGE_OVERLAP_SQM;
    }

    /**
     * @param  array<int, array{0:float,1:float}>  $points
     * @return array<int, array{0:float,1:float}>
     */
    private function ensureCcw(array $points): array
    {
        return $this->signedArea($points) < 0.0 ? array_values(array_reverse($points)) : array_values($points);
    }

    /** @param  array<int, array{0:float,1:float}>  $points */
    private function signedArea(array $points): float
    {
        $n = count($points);
        if ($n < 3) {
            return 0.0;
        }
        $sum = 0.0;
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $sum += ($points[$j][0] * $points[$i][1]) - ($points[$i][0] * $points[$j][1]);
        }

        return $sum * 0.5;
    }

    /**
     * Ear-clipping triangulation of a simple CCW planar polygon.
     *
     * @param  array<int, array{0:float,1:float}>  $polygon
     * @return list<array{0:array{0:float,1:float},1:array{0:float,1:float},2:array{0:float,1:float}}>
     */
    private function triangulate(array $polygon): array
    {
        $vertices = array_values($polygon);
        $triangles = [];
        $guard = count($vertices) * count($vertices) + 16;

        while (count($vertices) > 3 && $guard-- > 0) {
            $n = count($vertices);
            $clipped = false;

            for ($i = 0; $i < $n; $i++) {
                $prev = $vertices[($i - 1 + $n) % $n];
                $curr = $vertices[$i];
                $next = $vertices[($i + 1) % $n];

                if ($this->cross($prev, $curr, $next) <= self::EPSILON) {
                    continue;
                }

                $containsOther = false;
                for ($j = 0; $j < $n; $j++) {
                    if ($j === $i || $j === ($i - 1 + $n) % $n || $j === ($i + 1) % $n) {
                        continue;
                    }
                    if ($this->pointInTriangle($vertices[$j], $prev, $curr, $next)) {
                        $containsOther = true;
                        break;
                    }
                }

                if ($containsOther) {
                    continue;
                }

                $triangles[] = [$prev, $curr, $next];
                array_splice($vertices, $i, 1);
                $clipped = true;
                break;
            }

            if (! $clipped) {
                // Remove collinear or zero-area corners so nearly straight edges finish cleanly.
                $removed = false;
                for ($i = 0; $i < $n; $i++) {
                    $prev = $vertices[($i - 1 + $n) % $n];
                    $curr = $vertices[$i];
                    $next = $vertices[($i + 1) % $n];
                    if (abs($this->cross($prev, $curr, $next)) <= self::EPSILON) {
                        array_splice($vertices, $i, 1);
                        $removed = true;
                        break;
                    }
                }
                if (! $removed) {
                    break;
                }
            }
        }

        if (count($vertices) === 3 && $this->cross($vertices[0], $vertices[1], $vertices[2]) > self::EPSILON) {
            $triangles[] = [$vertices[0], $vertices[1], $vertices[2]];
        }

        return $triangles;
    }

    /**
     * @param  array{0:array{0:float,1:float},1:array{0:float,1:float},2:array{0:float,1:float}}  $tri
     * @return array{0:float,1:float,2:float,3:float} [minX, minY, maxX, maxY]
     */
    private function triangleBounds(array $tri): array
    {
        return [
            min($tri[0][0], $tri[1][0], $tri[2][0]),
            min($tri[0][1], $tri[1][1], $tri[2][1]),
            max($tri[0][0], $tri[1][0], $tri[2][0]),
            max($tri[0][1], $tri[1][1], $tri[2][1]),
        ];
    }

    /**
     * Sutherland-Hodgman convex clipping of two CCW triangles.
     *
     * @param  array<int, array{0:float,1:float}>  $subject
     * @param  array<int, array{0:float,1:float}>  $clip
     */
    private function clipTriangleIntersectionArea(array $subject, array $clip): float
    {
        $output = $subject;
        $clipCount = count($clip);

        for ($edge = 0; $edge < $clipCount; $edge++) {
            $e1 = $clip[$edge];
            $e2 = $clip[($edge + 1) % $clipCount];
            $input = $output;
            $output = [];
            $inCount = count($input);
            if ($inCount === 0) {
                return 0.0;
            }

            $s = $input[$inCount - 1];
            $sInside = $this->cross($e1, $e2, $s) >= -self::EPSILON;

            for ($i = 0; $i < $inCount; $i++) {
                $e = $input[$i];
                $eInside = $this->cross($e1, $e2, $e) >= -self::EPSILON;

                if ($eInside) {
                    if (! $sInside) {
                        $hit = $this->lineIntersection($s, $e, $e1, $e2);
                        if ($hit !== null) {
                            $output[] = $hit;
                        }
                    }
                    $output[] = $e;
                } elseif ($sInside) {
                    $hit = $this->lineIntersection($s, $e, $e1, $e2);
                    if ($hit !== null) {
                        $output[] = $hit;
                    }
                }

                $s = $e;
                $sInside = $eInside;
            }
        }

        if (count($output) < 3) {
            return 0.0;
        }

        return abs($this->signedArea($output));
    }

    /**
     * @param  array{0:float,1:float}  $a
     * @param  array{0:float,1:float}  $b
     * @param  array{0:float,1:float}  $c
     */
    private function cross(array $a, array $b, array $c): float
    {
        return ($b[0] - $a[0]) * ($c[1] - $a[1]) - ($b[1] - $a[1]) * ($c[0] - $a[0]);
    }

    /**
     * @param  array{0:float,1:float}  $p
     * @param  array{0:float,1:float}  $a
     * @param  array{0:float,1:float}  $b
     * @param  array{0:float,1:float}  $c
     */
    private function pointInTriangle(array $p, array $a, array $b, array $c): bool
    {
        return $this->cross($a, $b, $p) >= -self::EPSILON
            && $this->cross($b, $c, $p) >= -self::EPSILON
            && $this->cross($c, $a, $p) >= -self::EPSILON;
    }

    /**
     * @param  array{0:float,1:float}  $a
     * @param  array{0:float,1:float}  $b
     * @param  array{0:float,1:float}  $c
     * @param  array{0:float,1:float}  $d
     * @return array{0:float,1:float}|null
     */
    private function lineIntersection(array $a, array $b, array $c, array $d): ?array
    {
        $abx = $b[0] - $a[0];
        $aby = $b[1] - $a[1];
        $cdx = $d[0] - $c[0];
        $cdy = $d[1] - $c[1];
        $denom = $abx * $cdy - $aby * $cdx;
        if (abs($denom) <= 1e-12) {
            return null;
        }
        $t = (($c[0] - $a[0]) * $cdy - ($c[1] - $a[1]) * $cdx) / $denom;

        return [$a[0] + $t * $abx, $a[1] + $t * $aby];
    }
}
