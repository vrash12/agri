<?php

namespace Tests\Feature;

use App\Models\FarmPlot;
use App\Models\User;
use App\Modules\Climate\Application\ParcelSatelliteHistory;
use App\Modules\Climate\Application\SatelliteIndex;
use App\Modules\Land\Application\ParcelOverlapAudit;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Synthetic fixtures only: municipality 1 is the account's, municipality 2 is foreign. */
class ParcelSpatialAnalysisTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array',
            'session.driver' => 'array',
            'services.google_maps.key' => '',
            'session.idle_timeout' => 120,
        ]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        Http::preventStrayRequests();
        $this->travelTo(now()->setDate(2026, 10, 19)->setTime(8, 0));
        $this->schema();
        $this->fixtures();
    }

    public function test_overlap_audit_flags_other_and_same_farmer_overlaps_and_allows_shared_edges(): void
    {
        // Plot 1 (farmer 1): [120.600, 15.700] to [120.602, 15.702]
        // Plot 2 (farmer 3, same muni): overlaps the eastern half of Plot 1 (~50% overlap)
        // Plot 3 (farmer 1, same farmer as Plot 1): nearly duplicates Plot 1 (~100% overlap)
        // Plot 5 (farmer 3, same muni): sits strictly adjacent to Plot 1's west edge (shared border only -> 0% overlap)
        // Plot 4 (farmer 2, FOREIGN muni 2): exact same coordinates as Plot 1 -> MUST NOT leak or flag!
        $this->updatePolygon(1, $this->box(15.700, 120.600, 15.702, 120.602));
        $this->updatePolygon(2, $this->box(15.700, 120.601, 15.702, 120.603));
        $this->updatePolygon(3, $this->box(15.700, 120.600, 15.702, 120.602));
        $this->updatePolygon(4, $this->box(15.700, 120.600, 15.702, 120.602));
        DB::table('farm_plots')->insert([
            'id' => 5, 'farmer_id' => 3, 'name' => 'Adjacent West', 'color' => '#123456', 'area_ha' => 4.8,
            'polygon_json' => json_encode($this->box(15.700, 120.598, 15.702, 120.600)),
        ]);

        // Even when batch requests only [1, 5], plot 1 is checked against all same-municipality candidates (2, 3).
        $response = $this->actingAs(User::findOrFail(1))
            ->getJson(route('farm-plots.overlaps', ['plot_ids' => [1, 5, 4]]))
            ->assertOk();

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame(2, $response->json('checked'));
        $this->assertSame(1, $response->json('counts.other_farmer'));
        $this->assertSame(0, $response->json('counts.same_farmer'));
        $this->assertCount(1, $response->json('flagged'));
        $this->assertSame(1, $response->json('flagged.0.plot_id'));
        $this->assertSame('other_farmer', $response->json('flagged.0.kind'));
        $this->assertSame(1, $response->json('flagged.0.other_farmer_count'));
        $this->assertSame(1, $response->json('flagged.0.same_farmer_count'));
        $this->assertGreaterThan(95.0, (float) $response->json('flagged.0.max_overlap_pct'));

        // Adjacent Plot 5 (shared edge only) must never be flagged.
        $flaggedIds = array_column($response->json('flagged'), 'plot_id');
        $this->assertNotContains(5, $flaggedIds);
        $this->assertNotContains(4, $flaggedIds);

        // No farmer PII or coordinates in response.
        $raw = $response->getContent();
        $this->assertStringNotContainsString('Ana', $raw);
        $this->assertStringNotContainsString('Foreign', $raw);
        $this->assertStringNotContainsString('120.600', $raw);

        // Same-farmer-only overlap test: move Plot 2 away so only Plot 1 & Plot 3 (same farmer) overlap.
        $this->updatePolygon(2, $this->box(15.710, 120.610, 15.712, 120.612));
        $sameFarmer = $this->actingAs(User::findOrFail(1))
            ->getJson(route('farm-plots.overlaps', ['plot_ids' => [1, 2, 3]]))
            ->assertOk();
        $this->assertSame(0, $sameFarmer->json('counts.other_farmer'));
        $this->assertSame(2, $sameFarmer->json('counts.same_farmer'));
        $this->assertSame('same_farmer', $sameFarmer->json('flagged.0.kind'));

        Http::assertNothingSent();
    }

    public function test_concave_interlocking_polygons_have_zero_overlap_and_overlapping_concave_polygons_are_measured(): void
    {
        $audit = app(ParcelOverlapAudit::class);

        // L-shape A occupying left + bottom; square B fitting strictly inside A's upper-right notch (shared edges only).
        $lShape = [
            [120.600, 15.700], [120.602, 15.700], [120.602, 15.701],
            [120.601, 15.701], [120.601, 15.702], [120.600, 15.702], [120.600, 15.700],
        ];
        $notchSquare = [
            [120.601, 15.701], [120.602, 15.701], [120.602, 15.702],
            [120.601, 15.702], [120.601, 15.701],
        ];
        $this->assertLessThan(0.01, $audit->intersectionAreaSquareMeters($lShape, $notchSquare));

        // Shift square left into the vertical arm of the L-shape: overlaps a 0.0005 x 0.001 deg rectangle (~5900 sq m).
        $intrudingSquare = [
            [120.6005, 15.701], [120.6015, 15.701], [120.6015, 15.702],
            [120.6005, 15.702], [120.6005, 15.701],
        ];
        $area = $audit->intersectionAreaSquareMeters($lShape, $intrudingSquare);
        $this->assertGreaterThan(4000.0, $area);
        $this->assertLessThan(8000.0, $area);
    }

    public function test_overlap_audit_skips_invalid_geometries_and_ignores_micro_slivers(): void
    {
        // Plot 1 and Plot 2 overlap by a 1m x 1m sliver (~1 sq m, < 10 sq m minimum) -> not flagged.
        $this->updatePolygon(1, $this->box(15.700000, 120.600000, 15.701000, 120.601000));
        $this->updatePolygon(2, $this->box(15.700000, 120.600995, 15.700008, 120.602000));
        // Plot 3 has invalid/empty geometry.
        DB::table('farm_plots')->where('id', 3)->update(['polygon_json' => '[]']);

        $response = $this->actingAs(User::findOrFail(1))
            ->getJson(route('farm-plots.overlaps', ['plot_ids' => [1, 2, 3]]))
            ->assertOk();

        $this->assertSame(3, $response->json('checked'));
        $this->assertSame(1, $response->json('skipped_invalid'));
        $this->assertSame(0, $response->json('counts.total'));
        $this->assertSame([], $response->json('flagged'));
    }

    public function test_overlaps_of_very_detailed_parcels_are_reported_without_invented_figures(): void
    {
        $circle = [];
        for ($i = 0; $i < 260; $i++) {
            $circle[] = ['lat' => 15.701 + 0.001 * sin(2 * M_PI * $i / 260), 'lng' => 120.601 + 0.001 * cos(2 * M_PI * $i / 260)];
        }
        $this->updatePolygon(1, $circle);
        $this->updatePolygon(2, $this->box(15.700, 120.6019, 15.702, 120.604));
        $this->updatePolygon(3, $this->box(15.900, 120.900, 15.901, 120.901));

        $this->actingAs(User::findOrFail(1))->getJson(route('farm-plots.overlaps', ['plot_ids' => [1]]))->assertOk()
            ->assertJsonPath('flagged.0.plot_id', 1)->assertJsonPath('flagged.0.unmeasured_count', 1)
            ->assertJsonPath('flagged.0.max_overlap_pct', null)->assertJsonPath('flagged.0.peers.0.overlap_ha', null);
    }

    public function test_season_diff_classifies_transitions_honestly_and_respects_municipality_scope(): void
    {
        // Plot 1: 2025 wet rice -> 2026 wet corn (switched)
        // Plot 2: not recorded in 2025 wet -> 2026 wet rice (newly_recorded)
        // Plot 3: 2025 wet corn -> not recorded in 2026 wet (no_longer_recorded)
        // Plot 5: 2025 wet rice -> 2026 wet rice (unchanged)
        // Plot 6: unrecorded in both (both_unrecorded)
        // Plot 4: foreign municipality (must not be counted or returned)
        DB::table('farm_plots')->insert([
            ['id' => 5, 'farmer_id' => 1, 'name' => 'Plot 5', 'color' => '#123456', 'area_ha' => 1.0, 'polygon_json' => json_encode($this->box(15.72, 120.62, 15.721, 120.621))],
            ['id' => 6, 'farmer_id' => 3, 'name' => 'Plot 6', 'color' => '#123456', 'area_ha' => 1.0, 'polygon_json' => json_encode($this->box(15.73, 120.63, 15.731, 120.631))],
        ]);

        $this->season(1, 1, 'rice', 2025, 'wet');
        $this->season(1, 1, 'corn', 2026, 'wet');
        $this->season(2, 1, 'rice', 2026, 'wet');
        $this->season(3, 1, 'corn', 2025, 'wet');
        // Stale cross-municipality crop season on plot 3 in 2026 must be ignored (treated as not_recorded).
        $this->season(3, 2, 'vegetables', 2026, 'wet');
        $this->season(5, 1, 'rice', 2025, 'wet');
        $this->season(5, 1, 'rice', 2026, 'wet');
        $this->season(4, 2, 'rice', 2025, 'wet');
        $this->season(4, 2, 'corn', 2026, 'wet');

        $response = $this->actingAs(User::findOrFail(1))
            ->getJson(route('farm-plots.season-diff', [
                'from_year' => 2025, 'from_season' => 'wet',
                'to_year' => 2026, 'to_season' => 'wet',
                'plot_ids' => [1, 2, 3, 4, 5, 6],
            ]))
            ->assertOk();

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertSame(5, $response->json('checked'));
        $this->assertSame([
            'switched' => 1,
            'newly_recorded' => 1,
            'no_longer_recorded' => 1,
            'unchanged' => 1,
            'both_unrecorded' => 1,
        ], $response->json('counts'));
        $this->assertCount(4, $response->json('changes'));

        $byPlot = collect($response->json('changes'))->keyBy('plot_id');
        $this->assertSame('switched', $byPlot[1]['status']);
        $this->assertSame('Rice / Palay', $byPlot[1]['from_label']);
        $this->assertSame('Corn', $byPlot[1]['to_label']);
        $this->assertSame('newly_recorded', $byPlot[2]['status']);
        $this->assertSame('no_longer_recorded', $byPlot[3]['status']);
        $this->assertSame('unchanged', $byPlot[5]['status']);
        $this->assertArrayNotHasKey(4, $byPlot->all());
        $this->assertArrayNotHasKey(6, $byPlot->all());

        $this->assertSame('rice', $response->json('transitions.0.from_crop'));
        $this->assertSame('corn', $response->json('transitions.0.to_crop'));
        $this->assertSame(1, $response->json('transitions.0.count'));
        $this->assertStringContainsString('does not confirm fallow land', (string) $response->json('limits'));

        // Identical periods are rejected with 422.
        $this->getJson(route('farm-plots.season-diff', [
            'from_year' => 2026, 'from_season' => 'wet',
            'to_year' => 2026, 'to_season' => 'wet',
            'plot_ids' => [1],
        ]))->assertUnprocessable();

        Http::assertNothingSent();
    }

    public function test_spatial_endpoints_enforce_roles_bounds_and_rate_limits(): void
    {
        foreach ([5, 7, 9] as $userId) {
            $this->actingAs(User::findOrFail($userId));
            $this->getJson(route('farm-plots.overlaps', ['plot_ids' => [1]]))->assertForbidden();
            $this->getJson(route('farm-plots.season-diff', [
                'from_year' => 2025, 'from_season' => 'wet', 'to_year' => 2026, 'to_season' => 'wet', 'plot_ids' => [1],
            ]))->assertForbidden();
        }
        auth()->logout();
        $this->getJson(route('farm-plots.overlaps', ['plot_ids' => [1]]))->assertUnauthorized();
        $this->getJson(route('farm-plots.season-diff', [
            'from_year' => 2025, 'from_season' => 'wet', 'to_year' => 2026, 'to_season' => 'wet', 'plot_ids' => [1],
        ]))->assertUnauthorized();

        $this->actingAs(User::findOrFail(1));
        $this->getJson(route('farm-plots.overlaps', ['plot_ids' => range(1, 201)]))->assertUnprocessable();
        $this->getJson(route('farm-plots.season-diff', [
            'from_year' => 2025, 'from_season' => 'wet', 'to_year' => 2026, 'to_season' => 'wet', 'plot_ids' => range(1, 201),
        ]))->assertUnprocessable();

        $this->assertContains('throttle:map-layer-batches', Route::getRoutes()->getByName('farm-plots.overlaps')->gatherMiddleware());
        $this->assertContains('throttle:map-layer-batches', Route::getRoutes()->getByName('farm-plots.season-diff')->gatherMiddleware());
    }

    public function test_satellite_view_exposes_only_allowlisted_saved_history_without_provider_requests(): void
    {
        $plot = FarmPlot::with('farmer')->findOrFail(1);
        $history = app(ParcelSatelliteHistory::class);
        foreach ([['2026-10-02', 0.42], ['2026-10-12', 0.68]] as [$date, $mean]) {
            $history->remember($plot, [
                'index' => 'ndvi',
                'resolution_m' => SatelliteIndex::definition('ndvi')['resolution_m'],
                'scene_cloud_limit' => 60,
                'observations' => [['date' => $date, 'mean' => $mean, 'valid_pixels' => 120, 'status' => 'available']],
            ]);
        }

        $response = $this->actingAs(User::findOrFail(1))
            ->get(route('farm-plots.satellite.show', ['plot' => 1, 'modal' => 1]))
            ->assertOk()
            ->assertSee('id="satelliteSavedTimelinePanel"', false)
            ->assertSee('parcel-satellite-timeline.js', false);

        preg_match('/id="satelliteConfig">(.*?)<\/script>/s', $response->getContent(), $match);
        $config = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertCount(2, $config['savedHistory']['ndvi']);
        $this->assertSame('2026-10-02', $config['savedHistory']['ndvi'][0]['date']);
        $this->assertSame(0.68, $config['savedHistory']['ndvi'][1]['mean']);
        $this->assertSame(60, $config['savedCloudLimits']['ndvi']);
        $this->assertArrayNotHasKey('series_key', $config['savedHistory']['ndvi'][0]);
        $this->assertArrayNotHasKey('checked_at', $config['savedHistory']['ndvi'][0]);
        Http::assertNothingSent();
    }

    /** @return list<array{lat:float,lng:float}> */
    private function box(float $minLat, float $minLng, float $maxLat, float $maxLng): array
    {
        return [
            ['lat' => $minLat, 'lng' => $minLng],
            ['lat' => $minLat, 'lng' => $maxLng],
            ['lat' => $maxLat, 'lng' => $maxLng],
            ['lat' => $maxLat, 'lng' => $minLng],
        ];
    }

    private function updatePolygon(int $plotId, array $points): void
    {
        DB::table('farm_plots')->where('id', $plotId)->update(['polygon_json' => json_encode($points)]);
    }

    private function season(int $plotId, int $municipalityId, string $crop, int $year, string $season): void
    {
        DB::table('parcel_crop_seasons')->insert([
            'municipality_id' => $municipalityId, 'farm_plot_id' => $plotId,
            'crop_year' => $year, 'season' => $season, 'crop' => $crop, 'planted_areas' => null,
        ]);
    }

    private function schema(): void
    {
        Schema::create('regions', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('code')->nullable(), $t->boolean('is_active')->default(true)]);
        Schema::create('provinces', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('code')->nullable(), $t->unsignedBigInteger('region_id')->nullable(), $t->boolean('is_active')->default(true)]);
        Schema::create('municipalities', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('province_id')->nullable(), $t->string('name'), $t->string('code')->nullable(), $t->boolean('is_active')->default(true)]);
        Schema::create('users', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->string('email')->unique(), $t->string('password'), $t->string('role'), $t->unsignedBigInteger('region_id')->nullable(), $t->unsignedBigInteger('province_id')->nullable(), $t->unsignedBigInteger('municipality_id')->nullable(), $t->boolean('is_active')->default(true), $t->timestamps()]);
        Schema::create('farmers', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('municipality_id'), $t->string('first_name'), $t->string('last_name'), $t->string('farm_location')->nullable(), $t->timestamps()]);
        Schema::create('farm_plots', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('farmer_id'), $t->string('name')->nullable(), $t->string('color')->nullable(), $t->longText('polygon_json')->nullable(), $t->decimal('area_ha', 10, 4)->nullable(), $t->timestamps()]);
        Schema::create('parcel_crop_seasons', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('municipality_id'), $t->unsignedBigInteger('farm_plot_id'), $t->unsignedSmallInteger('crop_year'), $t->string('season', 10), $t->string('crop', 40), $t->longText('planted_areas')->nullable(), $t->timestamps()]);
    }

    private function fixtures(): void
    {
        DB::table('provinces')->insert([['id' => 1, 'name' => 'Synthetic One', 'is_active' => 1], ['id' => 2, 'name' => 'Synthetic Two', 'is_active' => 1]]);
        DB::table('municipalities')->insert([['id' => 1, 'province_id' => 1, 'name' => 'San Mateo', 'is_active' => 1], ['id' => 2, 'province_id' => 2, 'name' => 'Foreign Town', 'is_active' => 1]]);
        $pw = bcrypt('SyntheticPass123!');
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Municipal Staff', 'email' => 'm1@example.test', 'password' => $pw, 'role' => 'municipal_staff', 'province_id' => 1, 'municipality_id' => 1, 'is_active' => 1],
            ['id' => 5, 'name' => 'Vet', 'email' => 'vet@example.test', 'password' => $pw, 'role' => 'provincial_veterinary_office', 'province_id' => 1, 'municipality_id' => null, 'is_active' => 1],
            ['id' => 7, 'name' => 'Evaluator', 'email' => 'eval@example.test', 'password' => $pw, 'role' => 'gis_evaluator', 'province_id' => 1, 'municipality_id' => null, 'is_active' => 1],
            ['id' => 9, 'name' => 'Visitor', 'email' => 'vis@example.test', 'password' => $pw, 'role' => 'visitor', 'province_id' => null, 'municipality_id' => null, 'is_active' => 1],
        ]);
        DB::table('farmers')->insert([
            ['id' => 1, 'municipality_id' => 1, 'first_name' => 'Ana', 'last_name' => 'Santos', 'farm_location' => 'San Isidro'],
            ['id' => 2, 'municipality_id' => 2, 'first_name' => 'Foreign', 'last_name' => 'Farmer', 'farm_location' => 'Malaya'],
            ['id' => 3, 'municipality_id' => 1, 'first_name' => 'Ben', 'last_name' => 'Cruz', 'farm_location' => 'Poblacion'],
        ]);
        $poly = json_encode($this->box(15.700, 120.600, 15.702, 120.602));
        DB::table('farm_plots')->insert([
            ['id' => 1, 'farmer_id' => 1, 'name' => 'Plot 1', 'color' => '#123456', 'polygon_json' => $poly, 'area_ha' => 4.8],
            ['id' => 2, 'farmer_id' => 3, 'name' => 'Plot 2', 'color' => '#123456', 'polygon_json' => $poly, 'area_ha' => 4.8],
            ['id' => 3, 'farmer_id' => 1, 'name' => 'Plot 3', 'color' => '#123456', 'polygon_json' => $poly, 'area_ha' => 4.8],
            ['id' => 4, 'farmer_id' => 2, 'name' => 'Foreign Plot', 'color' => '#123456', 'polygon_json' => $poly, 'area_ha' => 4.8],
        ]);
    }
}
