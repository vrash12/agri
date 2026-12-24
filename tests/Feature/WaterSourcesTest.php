<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WaterSource;
use App\Modules\Agriculture\Application\WaterSources;
use App\Support\ConcurrentWrite;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Once;
use Tests\TestCase;

class WaterSourcesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array',
            'session.driver' => 'array', 'session.idle_timeout' => 15, 'auth.defaults.guard' => 'web',
            'app.url' => 'http://localhost', 'lgu_websites.domain' => null, 'services.google_maps.key' => null]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        Http::fake();
        Http::preventStrayRequests();
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(9, 0));
        $this->fixtures();
    }

    public function test_municipal_staff_and_head_create_update_and_delete_with_metadata_only_audit(): void
    {
        $this->actingAs(User::findOrFail(1))->get(route('water-sources.create'))->assertOk()->assertSee('Draw service area');
        $this->post(route('water-sources.store'), $this->payload(['notes' => 'Secret caretaker note']))
            ->assertRedirect(route('water-sources.index'));
        $source = WaterSource::sole();
        $this->assertSame([1, 1, 'small_water_impounding'], [$source->municipality_id, $source->created_by, $source->type]);
        $this->assertEqualsWithDelta(15.0, $source->service_area_min_lat + 0.01, 0.0001);
        $this->assertGreaterThan(400, $source->service_area_ha);

        $this->actingAs(User::findOrFail(2))->get(route('water-sources.edit', $source))->assertOk();
        $this->put(route('water-sources.update', $source), $this->payload(['status' => 'needs_repair', 'notes' => 'Another private note',
            '_record_version' => ConcurrentWrite::version($source->fresh())]))->assertRedirect(route('water-sources.index'));
        $this->assertSame(['needs_repair', 2], [$source->fresh()->status, $source->fresh()->updated_by]);
        $this->delete(route('water-sources.destroy', $source))->assertRedirect(route('water-sources.index'));
        $this->assertSame(0, WaterSource::count());

        $events = DB::table('audit_logs')->where('module', 'Water sources')->orderBy('id')->pluck('event')->all();
        $this->assertSame(['water_source_created', 'water_source_updated', 'water_source_deleted'], $events);
        $audit = DB::table('audit_logs')->get()->toJson();
        $this->assertStringNotContainsString('Secret caretaker note', $audit);
        $this->assertStringNotContainsString('Another private note', $audit);
        $this->assertStringNotContainsString('Sample SWIP', $audit);
        $updated = json_decode(DB::table('audit_logs')->where('event', 'water_source_updated')->value('metadata'), true);
        $this->assertSame('needs_repair', $updated['status']);
        $this->assertContains('notes', $updated['changed_fields']);
    }

    public function test_provincial_staff_need_an_authorized_municipality_and_other_offices_are_isolated(): void
    {
        $this->actingAs(User::findOrFail(4))->post(route('water-sources.store'), $this->payload())->assertSessionHasErrors('municipality_id');
        $this->post(route('water-sources.store'), $this->payload(['municipality_id' => 3]))->assertSessionHasErrors('municipality_id');
        $this->post(route('water-sources.store'), $this->payload(['municipality_id' => 2]))->assertRedirect(route('water-sources.index'));
        $this->assertSame(2, WaterSource::sole()->municipality_id);

        $source = $this->source(1, 'Town A dam');
        $other = User::findOrFail(3);
        $this->actingAs($other)->get(route('water-sources.edit', $source))->assertForbidden();
        $this->put(route('water-sources.update', $source), $this->payload(['_record_version' => ConcurrentWrite::version($source)]))->assertForbidden();
        $this->delete(route('water-sources.destroy', $source))->assertForbidden();
        $this->get(route('water-sources.index'))->assertOk()->assertDontSee('Town A dam');
        // Municipal staff cannot move a record into another municipality.
        $this->actingAs(User::findOrFail(1))->put(route('water-sources.update', $source), $this->payload(['municipality_id' => 2,
            '_record_version' => ConcurrentWrite::version($source)]))->assertSessionHasErrors('municipality_id');
        $this->assertSame(1, $source->fresh()->municipality_id);
    }

    public function test_oversight_roles_are_read_only_and_veterinary_and_evaluator_accounts_are_denied(): void
    {
        $source = $this->source(1, 'Visible dam');
        foreach ([5, 6, 9] as $id) {
            $user = User::findOrFail($id);
            $this->actingAs($user)->get(route('water-sources.index'))->assertOk()->assertSee('Visible dam')->assertSee('Read-only oversight')
                ->assertDontSee(route('water-sources.create'));
            $this->get(route('water-sources.create'))->assertForbidden();
            $this->post(route('water-sources.store'), $this->payload(['municipality_id' => 1]))->assertForbidden();
            $this->put(route('water-sources.update', $source), $this->payload(['_record_version' => ConcurrentWrite::version($source)]))->assertForbidden();
            $this->delete(route('water-sources.destroy', $source))->assertForbidden();
            $this->getJson(route('water-sources.map'))->assertOk()->assertJsonPath('sources.0.name', 'Visible dam');
        }
        foreach ([7, 8] as $id) {
            $this->actingAs(User::findOrFail($id));
            $this->assertContains($this->get(route('water-sources.index'))->getStatusCode(), [302, 403]);
            $this->getJson(route('water-sources.map'))->assertForbidden();
            $this->post(route('water-sources.store'), $this->payload(['municipality_id' => 1]));
            $this->assertFalse(User::findOrFail($id)->can('viewAny', WaterSource::class));
        }
        $this->assertSame(1, WaterSource::count());
        $this->actingAs(User::findOrFail(1))->get(route('machinery-inventory.index'))->assertOk()->assertSee('Water sources')->assertSee(route('water-sources.index'), false);
    }

    public function test_validation_rejects_points_outside_the_philippines_and_invalid_service_areas(): void
    {
        $this->actingAs(User::findOrFail(1));
        $this->post(route('water-sources.store'), $this->payload(['latitude' => 35.6, 'longitude' => 139.7]))->assertSessionHasErrors(['latitude', 'longitude']);
        $this->post(route('water-sources.store'), $this->payload(['service_area' => json_encode(['type' => 'Polygon', 'coordinates' => [[
            [120.49, 14.99], [120.51, 15.01], [120.51, 14.99], [120.49, 15.01], [120.49, 14.99]]]])]))->assertSessionHasErrors('service_area');
        $this->post(route('water-sources.store'), $this->payload(['service_area' => '{not json']))->assertSessionHasErrors('service_area');
        $this->post(route('water-sources.store'), $this->payload(['service_area' => json_encode(['type' => 'Point', 'coordinates' => [120.5, 15]])]))->assertSessionHasErrors('service_area');
        $ring = [];
        for ($i = 0; $i < 600; $i++) {
            $angle = 2 * M_PI * $i / 600;
            $ring[] = [120.5 + 0.01 * cos($angle), 15 + 0.01 * sin($angle)];
        }
        $ring[] = $ring[0];
        $this->post(route('water-sources.store'), $this->payload(['service_area' => json_encode(['type' => 'Polygon', 'coordinates' => [$ring]])]))
            ->assertSessionHasErrors('service_area');
        $this->post(route('water-sources.store'), $this->payload(['service_area' => json_encode(['type' => 'Polygon', 'coordinates' => [[
            [130.0, 15.0], [130.1, 15.0], [130.1, 15.1], [130.0, 15.0]]]])]))->assertSessionHasErrors('service_area');
        // Thousands of points are refused by count, before the quadratic ring checks.
        $dense = array_map(fn (int $i): array => [round(120.5 + 0.01 * cos($i / 400), 4), round(15 + 0.01 * sin($i / 400), 4)], range(0, 2500));
        $started = microtime(true);
        $this->post(route('water-sources.store'), $this->payload(['service_area' => json_encode(['type' => 'Polygon', 'coordinates' => [[...$dense, $dense[0]]]])]))
            ->assertSessionHasErrors('service_area');
        $this->assertLessThan(2.0, microtime(true) - $started);
        $this->post(route('water-sources.store'), $this->payload(['type' => 'river']))->assertSessionHasErrors('type');
        $this->assertSame(0, WaterSource::count());
        // A point without a service area is valid.
        $this->post(route('water-sources.store'), $this->payload(['service_area' => '']))->assertRedirect();
        $this->assertNull(WaterSource::sole()->service_area_ha);
    }

    public function test_stale_or_missing_versions_are_rejected(): void
    {
        $source = $this->source(1, 'Shared dam');
        $version = ConcurrentWrite::version($source);
        $source->forceFill(['status' => 'not_functional'])->save();
        $this->actingAs(User::findOrFail(1))->put(route('water-sources.update', $source), $this->payload(['_record_version' => $version]))
            ->assertSessionHasErrors('_record_version');
        $this->put(route('water-sources.update', $source), $this->payload())->assertSessionHasErrors('_record_version');
        $this->assertSame('not_functional', $source->fresh()->status);
        $this->assertSame('Shared dam', $source->fresh()->name);
    }

    public function test_map_endpoint_respects_scope_workspace_filters_and_cap(): void
    {
        $this->source(1, 'Town A dam');
        $this->source(2, 'Town B well', ['type' => 'shallow_tube_well']);
        $this->source(3, 'Other province reservoir');

        $this->actingAs(User::findOrFail(1))->getJson(route('water-sources.map'))->assertOk()
            ->assertJsonCount(1, 'sources')->assertJsonPath('sources.0.name', 'Town A dam')
            ->assertJsonPath('sources.0.service_area.0.0.0', [14.99, 120.49]);
        // Municipal staff cannot widen the workspace through parameters.
        $this->getJson(route('water-sources.map', ['municipality_id' => 2]))->assertJsonCount(1, 'sources')->assertJsonPath('sources.0.name', 'Town A dam');

        $this->actingAs(User::findOrFail(4))->getJson(route('water-sources.map'))->assertOk()->assertJsonCount(2, 'sources');
        $this->getJson(route('water-sources.map', ['municipality_id' => 2]))->assertJsonCount(1, 'sources')->assertJsonPath('sources.0.name', 'Town B well');
        $this->getJson(route('water-sources.map', ['type' => 'shallow_tube_well']))->assertJsonCount(1, 'sources');
        $this->getJson(route('water-sources.map', ['municipality_id' => 3]))->assertUnprocessable();

        $this->actingAs(User::findOrFail(6))->getJson(route('water-sources.map'))->assertJsonCount(3, 'sources');
        $this->getJson(route('water-sources.map', ['province_id' => 2]))->assertJsonCount(1, 'sources')->assertJsonPath('sources.0.name', 'Other province reservoir');

        $rows = [];
        for ($i = 0; $i < WaterSources::MAP_LIMIT + 5; $i++) {
            $rows[] = ['municipality_id' => 1, 'name' => sprintf('Well %03d', $i), 'type' => 'shallow_tube_well', 'status' => 'functional',
                'latitude' => 15.0, 'longitude' => 120.5, 'created_at' => now(), 'updated_at' => now()];
        }
        foreach (array_chunk($rows, 100) as $chunk) {
            DB::table('water_sources')->insert($chunk);
        }
        $this->actingAs(User::findOrFail(1))->getJson(route('water-sources.map'))->assertOk()
            ->assertJsonCount(WaterSources::MAP_LIMIT, 'sources')->assertJsonPath('truncated', true)->assertJsonPath('total', WaterSources::MAP_LIMIT + 6);
    }

    public function test_parcel_page_shows_covering_service_areas_and_hides_neighbouring_details(): void
    {
        $this->source(1, '<script>alert(1)</script> Dam', ['status' => 'not_functional']);
        $page = $this->actingAs(User::findOrFail(1))->get(route('farm-plots.agronomy.show', 1))->assertOk();
        $page->assertSee('Within the service area of:')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Dam', false)
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('Not functional')->assertSee('may not deliver water');

        // The parcel outside every service area.
        $this->get(route('farm-plots.agronomy.show', 2))->assertOk()->assertSee('No recorded irrigation service area covers this parcel')
            ->assertSee(route('water-sources.create', ['municipality_id' => 1]), false);

        // A neighbouring LGU's facility also covers parcel 1: counted, never described, for municipal staff.
        $this->source(2, 'Neighbour secret dam');
        $this->get(route('farm-plots.agronomy.show', 1))->assertOk()->assertSee('neighbouring LGU')->assertDontSee('Neighbour secret dam');
        // Provincial oversight can see both.
        $this->actingAs(User::findOrFail(5))->get(route('farm-plots.agronomy.show', 1))->assertOk()->assertSee('Neighbour secret dam')
            ->assertDontSee('Record a water source and its service area');
    }

    public function test_index_escapes_names_and_summarizes_counts(): void
    {
        $this->source(1, '<b>Bold</b> dam');
        $this->source(1, 'Repair well', ['status' => 'needs_repair', 'type' => 'shallow_tube_well']);
        $this->actingAs(User::findOrFail(1))->get(route('water-sources.index'))->assertOk()
            ->assertSee('&lt;b&gt;Bold&lt;/b&gt; dam', false)->assertDontSee('<b>Bold</b>', false)->assertSee('1 need repair');
        $this->get(route('water-sources.index', ['status' => 'needs_repair']))->assertSee('Repair well')->assertDontSee('Bold&lt;/b&gt; dam', false);
        $export = $this->get(route('water-sources.export'))->assertOk();
        $this->assertStringContainsString('Repair well', $export->streamedContent());
    }

    public function test_the_feature_stays_hidden_until_its_migration_is_applied(): void
    {
        Schema::drop('water_sources');
        Once::flush();
        $this->assertFalse(WaterSources::installed());
        $this->actingAs(User::findOrFail(1))->get(route('water-sources.index'))->assertNotFound();
        $this->getJson(route('water-sources.map'))->assertNotFound();
        $this->get('/water-sources/5/edit')->assertNotFound();
        $this->get(route('machinery-inventory.index'))->assertOk()->assertSee('Machinery Inventory')->assertDontSee(route('water-sources.index'), false);
        $this->get(route('farm-plots.agronomy.show', 1))->assertOk()->assertDontSee('Irrigation access');
    }

    /** @param  array<string, mixed>  $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Sample SWIP', 'type' => 'small_water_impounding', 'status' => 'functional', 'barangay' => 'Centro',
            'latitude' => '15.0050000', 'longitude' => '120.4950000', 'managed_by' => 'LGU', 'year_completed' => 2019,
            'service_area' => json_encode($this->square()),
        ], $overrides);
    }

    private function square(): array
    {
        return ['type' => 'Polygon', 'coordinates' => [[[120.49, 14.99], [120.51, 14.99], [120.51, 15.01], [120.49, 15.01], [120.49, 14.99]]]];
    }

    /** @param  array<string, mixed>  $overrides */
    private function source(int $municipalityId, string $name, array $overrides = []): WaterSource
    {
        $source = new WaterSource(array_merge(['name' => $name, 'type' => 'small_diversion_dam', 'status' => 'functional',
            'latitude' => 15.0, 'longitude' => 120.5], $overrides));
        $source->municipality_id = $municipalityId;
        $source->forceFill(['service_area' => $this->square(), 'service_area_ha' => 460.0, 'service_area_min_lat' => 14.99,
            'service_area_max_lat' => 15.01, 'service_area_min_lng' => 120.49, 'service_area_max_lng' => 120.51])->save();

        return $source->fresh();
    }

    private function fixtures(): void
    {
        DB::table('regions')->insert(['id' => 1, 'code' => 'R-T', 'name' => 'Sample region', 'is_active' => true]);
        DB::table('provinces')->insert(['id' => 1, 'name' => 'Sample province', 'is_active' => true, 'region_id' => 1]);
        DB::table('provinces')->insert(['id' => 2, 'name' => 'Second province', 'is_active' => true, 'region_id' => 1]);
        DB::table('municipalities')->insert(['id' => 1, 'name' => 'Town A', 'province_id' => 1, 'is_active' => true]);
        DB::table('municipalities')->insert(['id' => 2, 'name' => 'Town B', 'province_id' => 1, 'is_active' => true]);
        DB::table('municipalities')->insert(['id' => 3, 'name' => 'Town C', 'province_id' => 2, 'is_active' => true]);
        DB::table('farmers')->insert(['id' => 1, 'municipality_id' => 1, 'first_name' => 'Juana', 'last_name' => 'Sample']);
        $inside = [['lat' => 14.998, 'lng' => 120.498], ['lat' => 14.998, 'lng' => 120.502], ['lat' => 15.002, 'lng' => 120.502], ['lat' => 15.002, 'lng' => 120.498]];
        $outside = [['lat' => 15.098, 'lng' => 120.598], ['lat' => 15.098, 'lng' => 120.602], ['lat' => 15.102, 'lng' => 120.602], ['lat' => 15.102, 'lng' => 120.598]];
        foreach ([1 => $inside, 2 => $outside] as $id => $ring) {
            DB::table('farm_plots')->insert(['id' => $id, 'farmer_id' => 1, 'name' => 'Parcel '.$id, 'polygon_json' => json_encode($ring),
                'area_ha' => 19.0, 'centroid_lat' => $ring[0]['lat'] + 0.002, 'centroid_lng' => $ring[0]['lng'] + 0.002, 'color' => '#2f8a50']);
        }
        $users = [
            [1, 'Office Staff One', User::ROLE_MUNICIPAL_STAFF, 1, null, null], [2, 'Town Head', User::ROLE_MUNICIPAL_HEAD, 1, null, null],
            [3, 'Other Town Staff', User::ROLE_MUNICIPAL_STAFF, 2, null, null], [4, 'Province Staff', User::ROLE_PROVINCIAL_STAFF, null, 1, null],
            [5, 'Super Admin', User::ROLE_SUPER_ADMIN, null, 1, null], [6, 'Owner', User::ROLE_SYSTEM_OWNER, null, null, null],
            [7, 'Veterinary', User::ROLE_PROVINCIAL_VET, null, 1, null], [8, 'Evaluator', User::ROLE_GIS_EVALUATOR, null, null, null],
            [9, 'Regional Head', User::ROLE_REGIONAL_HEAD, null, null, 1],
        ];
        foreach ($users as [$id, $name, $role, $municipality, $province, $region]) {
            DB::table('users')->insert(['id' => $id, 'name' => $name, 'email' => 'user'.$id.'@example.test', 'password' => Hash::make('unused-'.$id),
                'role' => $role, 'municipality_id' => $municipality, 'province_id' => $province, 'region_id' => $region, 'is_active' => true,
                'evaluation_expires_at' => $id === 8 ? now()->addDay() : null]);
        }
    }
}
