<?php

namespace App\Support;

/**
 * Whether a point falls inside (or on the edge of) a saved GeoJSON Polygon/MultiPolygon.
 *
 * Kept outside GeoGeometry on purpose: ParcelSatelliteHistory includes a hash of that file in
 * its cache keys, so adding an unrelated method there would hide every parcel's saved readings.
 */
final class PointInPolygon
{
    private const EDGE_TOLERANCE_DEGREES = 1e-9;

    /**
     * Holes and their edges are excluded; a malformed geometry contains nothing.
     *
     * @param  array<string, mixed>  $geometry
     */
    public static function contains(array $geometry, float $lat, float $lng): bool
    {
        $coordinates = $geometry['coordinates'] ?? null;
        $polygons = match ($geometry['type'] ?? null) {
            'Polygon' => [$coordinates],
            'MultiPolygon' => $coordinates,
            default => null,
        };
        if (! is_array($polygons)) {
            return false;
        }

        foreach ($polygons as $polygon) {
            if (! is_array($polygon) || $polygon === []) {
                continue;
            }
            $rings = array_values($polygon);
            if (self::inRing($rings[0], $lng, $lat, true)
                && ! self::inAnyHole(array_slice($rings, 1), $lng, $lat)) {
                return true;
            }
        }

        return false;
    }

    /** @param  list<mixed>  $holes */
    private static function inAnyHole(array $holes, float $x, float $y): bool
    {
        foreach ($holes as $hole) {
            if (self::inRing($hole, $x, $y, true)) {
                return true;
            }
        }

        return false;
    }

    private static function inRing(mixed $ring, float $x, float $y, bool $edgeCounts): bool
    {
        if (! is_array($ring) || count($ring) < 4) {
            return false;
        }
        $ring = array_values($ring);
        $inside = false;
        for ($i = 0, $j = count($ring) - 1, $n = count($ring); $i < $n; $j = $i++) {
            if (! is_numeric($ring[$i][0] ?? null) || ! is_numeric($ring[$i][1] ?? null)
                || ! is_numeric($ring[$j][0] ?? null) || ! is_numeric($ring[$j][1] ?? null)) {
                return false;
            }
            [$ax, $ay, $bx, $by] = [(float) $ring[$j][0], (float) $ring[$j][1], (float) $ring[$i][0], (float) $ring[$i][1]];
            if (self::onSegment($x, $y, $ax, $ay, $bx, $by)) {
                return $edgeCounts;
            }
            if (($by > $y) !== ($ay > $y) && $x < ($ax - $bx) * ($y - $by) / ($ay - $by) + $bx) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    private static function onSegment(float $x, float $y, float $ax, float $ay, float $bx, float $by): bool
    {
        $length = ($bx - $ax) ** 2 + ($by - $ay) ** 2;
        $t = $length > 0.0 ? max(0.0, min(1.0, (($x - $ax) * ($bx - $ax) + ($y - $ay) * ($by - $ay)) / $length)) : 0.0;

        return hypot($x - $ax - $t * ($bx - $ax), $y - $ay - $t * ($by - $ay)) <= self::EDGE_TOLERANCE_DEGREES;
    }
}
