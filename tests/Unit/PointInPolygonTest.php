<?php

namespace Tests\Unit;

use App\Support\PointInPolygon;
use PHPUnit\Framework\TestCase;

class PointInPolygonTest extends TestCase
{
    public function test_points_inside_on_the_edge_outside_and_in_a_hole(): void
    {
        $square = ['type' => 'Polygon', 'coordinates' => [
            [[120.0, 15.0], [120.1, 15.0], [120.1, 15.1], [120.0, 15.1], [120.0, 15.0]],
            [[120.04, 15.04], [120.06, 15.04], [120.06, 15.06], [120.04, 15.06], [120.04, 15.04]],
        ]];
        $this->assertTrue(PointInPolygon::contains($square, 15.02, 120.02));
        $this->assertTrue(PointInPolygon::contains($square, 15.0, 120.05), 'outer edge');
        $this->assertTrue(PointInPolygon::contains($square, 15.1, 120.1), 'corner');
        $this->assertFalse(PointInPolygon::contains($square, 15.05, 120.05), 'hole');
        $this->assertFalse(PointInPolygon::contains($square, 15.2, 120.05));
        $this->assertFalse(PointInPolygon::contains($square, 120.02, 15.02), 'latitude and longitude are not interchangeable');
    }

    public function test_multipolygons_and_malformed_geometry(): void
    {
        $ring = fn (float $lng): array => [[[$lng, 15.0], [$lng + 0.1, 15.0], [$lng + 0.1, 15.1], [$lng, 15.0]]];
        $multi = ['type' => 'MultiPolygon', 'coordinates' => [$ring(120.0), $ring(121.0)]];
        $this->assertTrue(PointInPolygon::contains($multi, 15.02, 121.05));
        $this->assertFalse(PointInPolygon::contains($multi, 15.02, 120.5));
        foreach ([[], ['type' => 'Point', 'coordinates' => [120, 15]], ['type' => 'Polygon', 'coordinates' => null],
            ['type' => 'Polygon', 'coordinates' => [[['x', 15], [120, 15], [120, 16], ['x', 15]]]]] as $broken) {
            $this->assertFalse(PointInPolygon::contains($broken, 15.0, 120.0));
        }
    }
}
