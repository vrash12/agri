<?php

namespace Tests\Feature;

use App\Models\FarmPlot;
use App\Models\User;
use App\Modules\Climate\Application\ClimateEvidenceContext;
use App\Modules\Climate\Application\ParcelSatelliteHistory;
use App\Modules\Climate\Application\SatelliteIndex;
use App\Modules\Climate\Application\SatelliteWarningConfirmations;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Synthetic fixtures only: municipality 1 is the staff account's, municipality 2 is foreign. */
class EvidenceMethodsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array',
            'session.driver' => 'array', 'session.idle_timeout' => 120, 'auth.defaults.guard' => 'web',
            'app.url' => 'http://localhost', 'lgu_websites.domain' => null, 'services.google_maps.key' => '']);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        Cache::flush();
        Http::fake();
        Http::preventStrayRequests();
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(9, 0));
        $this->fixtures();
    }

    public function test_municipal_staff_sees_values_that_follow_the_live_configuration(): void
    {
        $response = $this->actingAs(User::findOrFail(1))->get(route('evidence-methods.show'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertOk()
            ->assertSee('Methods &amp; thresholds', false)->assertSee('2026-10-19.1')->assertSee('Town A')
            ->assertSee('5.5–7')->assertSee('−30%')->assertSee('at least 35 °C')->assertSee('fell by at least 0.05')
            ->assertSee('data-print-page', false)->assertSee('js/print-page.js', false)
            ->assertSee('https://ecocrop.apps.fao.org/ecocrop/srv/en/dataSheet?id=1574', false);

        config(['climate.monitoring.rainfall_deficit_percent' => 42, 'climate.monitoring.high_temperature_c' => 37.5,
            'agronomy.profiles.rice.ph' => [5.1, 6.9], 'agronomy.freshness_days.satellite' => 21,
            'agronomy.profile_version' => '2026-12-10.test']);
        $this->get(route('evidence-methods.show'))->assertOk()
            ->assertSee('5.1–6.9')->assertDontSee('5.5–7')->assertSee('−42%')->assertSee('at least 37.5 °C')
            ->assertSee('within 21 days of today')->assertSee('2026-12-10.test');
    }

    public function test_page_is_linked_from_the_readiness_page(): void
    {
        $this->actingAs(User::findOrFail(1))->get(route('climate-risk.index'))->assertOk()
            ->assertSee(route('evidence-methods.show'), false);
    }

    public function test_veterinary_evaluator_and_visitor_accounts_and_guests_are_denied(): void
    {
        foreach ([5, 6, 7] as $id) {
            $response = $this->actingAs(User::findOrFail($id))->get(route('evidence-methods.show'));
            $this->assertContains($response->getStatusCode(), [302, 403], 'role '.$id);
            $this->assertStringNotContainsString('Satellite warnings checked in the field', (string) $response->getContent());
            $this->getJson(route('evidence-methods.show'))->assertForbidden();
        }
        auth()->logout();
        $this->get(route('evidence-methods.show'))->assertRedirect();
        $this->assertContains('throttle:30,1', Route::getRoutes()->getByName('evidence-methods.show')->gatherMiddleware());
    }

    public function test_confirmation_counts_follow_the_definitions_and_stay_inside_the_account_scope(): void
    {
        // Parcel 1: decline on Nov 10, wilting found Nov 15 -> confirmed.
        $this->history(1, 'ndvi', [['2026-11-01', 0.70], ['2026-11-10', 0.60]]);
        $this->fieldCheck(1, '2026-11-15', 'wilting');
        // Parcel 2: decline on Nov 8; a "not checked" visit is skipped, then a normal visit -> not confirmed.
        $this->history(2, 'ndvi', [['2026-11-01', 0.70], ['2026-11-08', 0.50]]);
        $this->fieldCheck(2, '2026-11-09', 'unknown');
        $this->fieldCheck(2, '2026-11-12', 'normal');
        // Parcel 3: NDMI declines Oct 30 and Nov 5 merge into one warning; the earlier visit and a
        // visit after the window do not count -> no field check yet.
        $this->history(3, 'ndmi', [['2026-10-20', 0.30], ['2026-10-30', 0.20], ['2026-11-05', 0.10]]);
        $this->fieldCheck(3, '2026-10-15', 'wilting');
        $this->fieldCheck(3, '2026-12-05', 'yellowing');
        // Parcel 5: pictures closer than the minimum gap and a fall smaller than the threshold are not warnings.
        $this->history(5, 'ndvi', [['2026-11-11', 0.70], ['2026-11-13', 0.40]]);
        $this->history(5, 'ndmi', [['2026-11-01', 0.30], ['2026-11-12', 0.28]]);
        // Parcel 6: a field check recorded for an older boundary never confirms.
        $this->history(6, 'ndvi', [['2026-11-01', 0.70], ['2026-11-10', 0.50]]);
        $this->fieldCheck(6, '2026-11-12', 'wilting', str_repeat('0', 64));
        // Parcel 4 belongs to another municipality.
        $this->history(4, 'ndvi', [['2026-11-01', 0.70], ['2026-11-10', 0.40]]);
        $this->fieldCheck(4, '2026-11-12', 'waterlogged');

        $own = app(SatelliteWarningConfirmations::class)->summarize(User::findOrFail(1));
        $this->assertSame(['confirmed' => 1, 'not_confirmed' => 1, 'no_field_check' => 2], $own['counts']);
        $this->assertSame(4, $own['warnings']);
        $this->assertSame(2, $own['checked']);
        $this->assertFalse($own['judgeable']);
        $this->assertNull($own['confirmed_percent']);
        $this->assertSame(['mapped' => 5, 'examined' => 5, 'with_history' => 5], $own['parcels']);
        $this->assertSame(['from' => '2026-09-11', 'to' => '2026-12-10'], $own['period']);
        $this->assertStringNotContainsString('polygon', json_encode($own));

        $foreign = app(SatelliteWarningConfirmations::class)->summarize(User::findOrFail(3));
        $this->assertSame(['confirmed' => 1, 'not_confirmed' => 0, 'no_field_check' => 0], $foreign['counts']);

        $this->actingAs(User::findOrFail(1))->get(route('evidence-methods.show'))->assertOk()
            ->assertSee('Too few to judge')->assertSee('2026-09-11 to 2026-12-10')
            ->assertDontSee('Foreign Farmer')->assertDontSee('Synthetic parcel');
        Http::assertNothingSent();
    }

    public function test_agreement_share_appears_only_with_enough_field_checked_warnings(): void
    {
        for ($id = 10; $id < 30; $id++) {
            $this->plot($id, 1);
            $this->history($id, 'ndvi', [['2026-11-01', 0.70], ['2026-11-10', 0.55]]);
            $this->fieldCheck($id, '2026-11-14', $id < 25 ? 'yellowing' : 'normal');
        }
        $summary = app(SatelliteWarningConfirmations::class)->summarize(User::findOrFail(1));
        $this->assertSame(20, $summary['checked']);
        $this->assertTrue($summary['judgeable']);
        $this->assertSame(75, $summary['confirmed_percent']);
        $this->actingAs(User::findOrFail(1))->get(route('evidence-methods.show'))->assertOk()
            ->assertSee('Agreement share: 75%')->assertDontSee('Too few to judge');
    }

    public function test_configuration_and_scope_text_are_escaped(): void
    {
        config(['agronomy.profile_version' => '<script>alert(1)</script>', 'agronomy.profiles.corn.label' => '<b>Corn</b>']);
        DB::table('municipalities')->where('id', 1)->update(['name' => 'Town <i>A</i>']);
        $this->actingAs(User::findOrFail(1))->get(route('evidence-methods.show'))->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;b&gt;Corn&lt;/b&gt;', false)->assertDontSee('<b>Corn</b>', false)
            ->assertDontSee('Town <i>A</i>', false);
    }

    /** @param  list<array{0: string, 1: float}>  $readings */
    private function history(int $plotId, string $index, array $readings): void
    {
        app(ParcelSatelliteHistory::class)->remember(FarmPlot::with('farmer')->findOrFail($plotId), [
            'index' => $index, 'resolution_m' => SatelliteIndex::definition($index)['resolution_m'], 'scene_cloud_limit' => 40,
            'observations' => array_map(fn (array $row): array => ['date' => $row[0], 'mean' => $row[1], 'valid_pixels' => 120, 'status' => 'available'], $readings),
        ]);
    }

    private function fieldCheck(int $plotId, string $date, string $condition, ?string $fingerprint = null): void
    {
        $plot = FarmPlot::with('farmer')->findOrFail($plotId);
        DB::table('parcel_field_assessments')->insert([
            'farm_plot_id' => $plotId, 'farmer_id' => $plot->farmer_id, 'municipality_id' => $plot->farmer->municipality_id,
            'crop_year' => 2026, 'season' => 'wet', 'crop' => 'rice', 'observed_on' => $date,
            'context_fingerprint' => $fingerprint ?? ClimateEvidenceContext::plot($plot),
            'evidence' => json_encode(['field_condition' => $condition, 'crop_stage' => 'vegetative']),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function plot(int $id, int $farmer): void
    {
        FarmPlot::query()->forceCreate(['id' => $id, 'farmer_id' => $farmer, 'name' => 'Synthetic parcel '.$id, 'color' => '#123456', 'area_ha' => 1.2,
            'polygon_json' => [['lat' => 15.6 + $id / 1000, 'lng' => 120.62], ['lat' => 15.6 + $id / 1000, 'lng' => 120.63], ['lat' => 15.61 + $id / 1000, 'lng' => 120.63]]]);
    }

    private function fixtures(): void
    {
        DB::table('provinces')->insert([['id' => 1, 'name' => 'Sample province', 'is_active' => true], ['id' => 2, 'name' => 'Other province', 'is_active' => true]]);
        DB::table('municipalities')->insert([['id' => 1, 'name' => 'Town A', 'province' => 'Sample province', 'province_id' => 1, 'is_active' => true],
            ['id' => 2, 'name' => 'Town B', 'province' => 'Other province', 'province_id' => 2, 'is_active' => true]]);
        DB::table('farmers')->insert([['id' => 1, 'municipality_id' => 1, 'first_name' => 'Synthetic', 'last_name' => 'One'],
            ['id' => 2, 'municipality_id' => 2, 'first_name' => 'Foreign', 'last_name' => 'Farmer']]);
        foreach ([1 => 1, 2 => 1, 3 => 1, 4 => 2, 5 => 1, 6 => 1] as $id => $farmer) {
            $this->plot($id, $farmer);
        }
        $users = [
            [1, User::ROLE_MUNICIPAL_STAFF, 1, null, false], [3, User::ROLE_MUNICIPAL_STAFF, 2, null, false],
            [5, User::ROLE_PROVINCIAL_VET, null, 1, false], [6, User::ROLE_GIS_EVALUATOR, null, null, false],
            [7, User::ROLE_SUPER_ADMIN, null, null, true],
        ];
        foreach ($users as [$id, $role, $municipality, $province, $visitor]) {
            DB::table('users')->insert(['id' => $id, 'name' => 'Synthetic office '.$id, 'email' => 'office'.$id.'@example.test',
                'password' => Hash::make('unused-'.$id), 'role' => $role, 'municipality_id' => $municipality, 'province_id' => $province,
                'is_active' => true, 'visitor_mode' => $visitor, 'evaluation_expires_at' => $role === User::ROLE_GIS_EVALUATOR ? now()->addDay() : null]);
        }
    }
}
