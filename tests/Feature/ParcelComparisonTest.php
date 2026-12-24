<?php

namespace Tests\Feature;

use App\Models\FarmerPortalAccount;
use App\Models\FarmPlot;
use App\Models\ParcelFieldAssessment;
use App\Models\User;
use App\Modules\Assistant\Infrastructure\CropAdviceAgent;
use App\Modules\Climate\Application\ClimateEvidenceContext;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Isolated, synthetic office/parcel records; the comparison never requests AI. */
class ParcelComparisonTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'cache.default' => 'array', 'session.driver' => 'array', 'session.idle_timeout' => 120,
            'services.google_maps.key' => '', 'assistant.enabled' => true]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        Http::preventStrayRequests();
        Http::fake();
        CropAdviceAgent::fake()->preventStrayPrompts();
        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(8, 0));
        $this->schema();
        $this->fixtures();
        FarmPlot::create(['farmer_id' => 1, 'name' => 'Second comparison parcel', 'color' => '#123456', 'area_ha' => 1.2,
            'polygon_json' => [['lat' => 15.68, 'lng' => 120.62], ['lat' => 15.68, 'lng' => 120.63], ['lat' => 15.69, 'lng' => 120.63]]]);
    }

    public function test_two_authorized_parcels_show_independent_saved_evidence_without_exposing_private_fields_or_writing(): void
    {
        foreach ([1 => 'rice', 3 => 'corn'] as $id => $crop) {
            DB::table('parcel_crop_seasons')->insert(['municipality_id' => 1, 'farm_plot_id' => $id,
                'crop_year' => 2026, 'season' => 'wet', 'crop' => $crop, 'notes' => 'Private crop note']);
        }
        $plot = FarmPlot::with('farmer')->findOrFail(1);
        ParcelFieldAssessment::create(['farm_plot_id' => 1, 'farmer_id' => 1, 'municipality_id' => 1,
            'crop_year' => 2026, 'season' => 'wet', 'crop' => 'rice', 'observed_on' => '2026-11-25',
            'context_fingerprint' => ClimateEvidenceContext::plot($plot), 'recorded_by' => 1,
            'evidence' => ['crop_stage' => 'vegetative', 'field_condition' => 'wilting', 'water_availability' => 'limited',
                'water_source' => 'Private canal note', 'water_observed_on' => '2026-11-25', 'follow_up_notes' => 'Private follow-up note']]);
        $before = $this->savedRows();
        $response = $this->actingAs(User::findOrFail(1))->getJson($this->url())
            ->assertOk()->assertJsonPath('period', ['year' => 2026, 'season' => 'wet'])->assertJsonCount(2, 'parcels')
            ->assertJsonPath('parcels.0.label', 'Parcel A')->assertJsonPath('parcels.1.label', 'Parcel B')
            ->assertJsonPath('parcels.0.name', 'Test parcel 1')->assertJsonPath('parcels.1.name', 'Second comparison parcel')
            ->assertJsonPath('parcels.0.items.0.text', 'Rice / Palay is recorded for the 2026 wet season.')
            ->assertJsonPath('parcels.1.items.0.text', 'Corn is recorded for the 2026 wet season.')
            ->assertJsonPath('parcels.0.items.1.status', 'available')->assertJsonPath('parcels.1.items.1.status', 'unavailable')
            ->assertSee('No AI was used')->assertSee('not a measurement at either parcel');
        foreach (['Private crop note', 'Private canal note', 'Private follow-up note', 'Synthetic', 'Farmer', 'Foreign',
            '120.62', 'polygon_json', 'context_fingerprint', 'categories', 'office1@example.test'] as $private) {
            $this->assertStringNotContainsString($private, $response->getContent());
        }
        foreach ($response->json('parcels') as $parcel) {
            $this->assertEqualsCanonicalizing(['label', 'name', 'headline', 'context', 'items', 'next_step', 'unavailable', 'limits', 'links'], array_keys($parcel));
            $this->assertCount(5, $parcel['items']);
            $this->assertCount(2, $parcel['links']);
            foreach ($parcel['items'] as $item) {
                $this->assertEqualsCanonicalizing(['key', 'title', 'status', 'scope', 'text', 'lines'], array_keys($item));
            }
        }
        $this->assertSame(route('farm-plots.agronomy.show', ['plot' => 3, 'year' => 2026, 'season' => 'wet']), $response->json('parcels.1.links.0.url'));
        $this->assertLessThanOrEqual(65536, strlen($response->getContent()));
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame($before, $this->savedRows());
        CropAdviceAgent::assertNeverPrompted();
        Http::assertNothingSent();
    }

    public function test_unauthorized_or_missing_comparison_target_is_not_found_before_any_evidence_read(): void
    {
        $this->actingAs(User::findOrFail(1));
        $evidenceReads = [];
        DB::listen(function (QueryExecuted $query) use (&$evidenceReads): void {
            if (preg_match('/(?:parcel_crop_seasons|parcel_field_assessments|harvest_records|climate_risk_source_readings)/', $query->sql)) {
                $evidenceReads[] = $query->sql;
            }
        });
        $this->getJson($this->url(2))->assertNotFound()->assertDontSee('Foreign');
        $this->getJson($this->url(99999))->assertNotFound();
        $this->assertSame([], $evidenceReads);
        CropAdviceAgent::assertNeverPrompted();
        Http::assertNothingSent();
    }

    public function test_same_parcel_invalid_parameters_and_different_authorized_lgus_are_rejected(): void
    {
        $this->actingAs(User::findOrFail(1))->getJson($this->url(1))->assertUnprocessable()->assertJsonValidationErrors('compare_plot_id');
        foreach (['', 'compare_plot_id[]=3', 'compare_plot_id=0', 'compare_plot_id=3&year=1989',
            'compare_plot_id=3&year=2028', 'compare_plot_id=3&year[]=2026', 'compare_plot_id=3&season=monsoon'] as $query) {
            $this->getJson('/farm-plots/1/agronomy/comparison?'.$query)->assertUnprocessable();
        }
        DB::table('municipalities')->where('id', 2)->update(['province_id' => 1]);
        $this->actingAs(User::findOrFail(3))->getJson($this->url(2))->assertUnprocessable()
            ->assertJsonValidationErrors('compare_plot_id')->assertSee('same LGU');
        CropAdviceAgent::assertNeverPrompted();
        Http::assertNothingSent();
    }

    public function test_missing_and_historical_evidence_remains_explicit_and_ai_configuration_is_not_required(): void
    {
        config(['assistant.enabled' => false]);
        DB::table('parcel_crop_seasons')->insert(['municipality_id' => 1, 'farm_plot_id' => 3,
            'crop_year' => 2025, 'season' => 'dry', 'crop' => 'corn']);
        $this->actingAs(User::findOrFail(1))->getJson($this->url(3, 2025, 'dry'))->assertOk()
            ->assertJsonPath('period', ['year' => 2025, 'season' => 'dry'])
            ->assertJsonCount(5, 'parcels.0.unavailable')->assertJsonCount(4, 'parcels.1.unavailable')
            ->assertJsonPath('parcels.1.items.0.text', 'Corn is recorded for the 2025 dry season.')
            ->assertSee('not the selected crop period')->assertSee('Missing data is not zero rainfall');
        $this->assertSame(0, cache()->get('assistant:requests:day:'.now()->utc()->format('Ymd'), 0));
        CropAdviceAgent::assertNeverPrompted();
        Http::assertNothingSent();
    }

    public function test_office_scope_restricted_roles_guests_and_farmer_portal_are_denied(): void
    {
        foreach ([2, 5, 7, 8, 9] as $id) {
            $this->actingAs(User::findOrFail($id))->getJson($this->url())->assertForbidden();
        }
        $this->app['auth']->forgetGuards();
        $this->getJson($this->url())->assertUnauthorized();
        auth()->guard('farmer')->setUser(new FarmerPortalAccount(['farmer_id' => 1, 'municipality_id' => 1]));
        auth()->shouldUse('web');
        $this->getJson($this->url())->assertUnauthorized();
        $this->actingAs(User::findOrFail(3))->getJson($this->url())->assertOk();
        CropAdviceAgent::assertNeverPrompted();
        Http::assertNothingSent();
    }

    public function test_oversized_comparison_fails_clearly_instead_of_dropping_evidence(): void
    {
        // SQLite permits this synthetic out-of-contract row; exercise the output
        // guard without depending on a provider or oversized production data.
        DB::table('farm_plots')->where('id', 3)->update(['name' => str_repeat('x', 66000)]);
        $this->actingAs(User::findOrFail(1))->getJson($this->url())->assertStatus(503)
            ->assertJsonPath('message', 'This comparison is too large for the map panel. Open each parcel’s Crop guidance and field checks instead.')
            ->assertJsonMissingPath('parcels');
        CropAdviceAgent::assertNeverPrompted();
        Http::assertNothingSent();
    }

    public function test_comparison_has_its_own_read_throttle_and_never_reserves_ai_allowance(): void
    {
        $route = Route::getRoutes()->getByName('farm-plots.agronomy.comparison');
        $this->assertSame(['GET', 'HEAD'], $route->methods());
        $this->assertContains('throttle:30,1,parcel-map-comparison', $route->gatherMiddleware());
        $this->actingAs(User::findOrFail(1));
        for ($i = 0; $i < 30; $i++) {
            $this->getJson($this->url())->assertOk();
        }
        $this->getJson($this->url())->assertStatus(429);
        $this->assertSame(0, cache()->get('assistant:requests:day:'.now()->utc()->format('Ymd'), 0));
        CropAdviceAgent::assertNeverPrompted();
        Http::assertNothingSent();
    }

    private function url(int $compare = 3, int $year = 2026, string $season = 'wet'): string
    {
        return '/farm-plots/1/agronomy/comparison?'.http_build_query(['compare_plot_id' => $compare, 'year' => $year, 'season' => $season]);
    }

    private function savedRows(): array
    {
        $rows = [];
        foreach (['farmers', 'farm_plots', 'parcel_crop_seasons', 'parcel_field_assessments', 'harvest_records', 'audit_logs'] as $table) {
            $rows[$table] = DB::table($table)->orderBy('id')->get()->toJson();
        }

        return $rows;
    }

    private function schema(): void
    {
        Schema::create('regions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->boolean('is_active');
        });
        Schema::create('provinces', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('region_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('municipalities', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('province');
            $table->string('code');
            $table->unsignedBigInteger('province_id');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->string('role');
            $table->unsignedBigInteger('municipality_id')->nullable();
            $table->unsignedBigInteger('province_id')->nullable();
            $table->unsignedBigInteger('region_id')->nullable();
            $table->boolean('visitor_mode')->default(false);
            $table->dateTime('evaluation_expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('farmers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('municipality_id');
            $table->string('first_name');
            $table->string('last_name');
            $table->timestamps();
        });
        Schema::create('farm_plots', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('farmer_id');
            $table->string('name');
            $table->json('polygon_json');
            $table->string('color');
            $table->decimal('area_ha', 15, 4);
            $table->timestamps();
        });
        Schema::create('parcel_crop_seasons', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('municipality_id');
            $table->unsignedBigInteger('farm_plot_id');
            $table->unsignedSmallInteger('crop_year');
            $table->string('season', 10);
            $table->string('crop', 30);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->json('planted_areas')->nullable();
            $table->timestamps();
        });
        Schema::create('harvest_records', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('municipality_id');
            $table->unsignedBigInteger('farmer_id')->nullable();
            $table->unsignedBigInteger('farm_plot_id')->nullable();
            $table->unsignedBigInteger('parcel_crop_season_id')->nullable();
            $table->string('planted_area_key', 64)->nullable();
            $table->unsignedBigInteger('rice_seed_distribution_id')->nullable();
            $table->string('commodity', 40);
            $table->string('variety', 120)->nullable();
            $table->string('season', 10)->nullable();
            $table->unsignedSmallInteger('harvest_year')->nullable();
            $table->date('date_harvested')->nullable();
            $table->decimal('area_harvested_ha', 12, 4)->nullable();
            $table->decimal('quantity', 14, 3)->nullable();
            $table->string('quantity_unit', 20)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
        });
        (require database_path('migrations/2026_08_19_000300_create_audit_logs_table.php'))->up();
        (require database_path('migrations/2026_10_19_000400_create_parcel_field_assessments_table.php'))->up();
    }

    private function fixtures(): void
    {
        DB::table('regions')->insert(['id' => 1, 'name' => 'Synthetic Region', 'is_active' => true]);
        DB::table('provinces')->insert([['id' => 1, 'name' => 'Tarlac', 'region_id' => 1], ['id' => 2, 'name' => 'Other', 'region_id' => null]]);
        DB::table('municipalities')->insert([
            ['id' => 1, 'name' => 'Ramos', 'province' => 'Tarlac', 'province_id' => 1, 'code' => 'RAMOS'],
            ['id' => 2, 'name' => 'Foreign Municipality', 'province' => 'Other', 'province_id' => 2, 'code' => 'OTHER'],
        ]);
        foreach ([1 => [User::ROLE_MUNICIPAL_STAFF, 1, null], 2 => [User::ROLE_MUNICIPAL_STAFF, 2, null],
            3 => [User::ROLE_SUPER_ADMIN, null, 1], 5 => [User::ROLE_PROVINCIAL_VET, null, 1],
            7 => [User::ROLE_GIS_EVALUATOR, null, null], 8 => [User::ROLE_MUNICIPAL_STAFF, 1, null],
            9 => [User::ROLE_SUPER_ADMIN, null, null]] as $id => [$role, $municipality, $province]) {
            DB::table('users')->insert(['id' => $id, 'name' => 'Synthetic office '.$id, 'email' => 'office'.$id.'@example.test',
                'password' => 'unused', 'role' => $role, 'municipality_id' => $municipality, 'province_id' => $province,
                'visitor_mode' => $id === 9, 'evaluation_expires_at' => $id === 7 ? now()->addDay() : null, 'is_active' => $id !== 8]);
        }
        DB::table('farmers')->insert([
            ['id' => 1, 'municipality_id' => 1, 'first_name' => 'Synthetic', 'last_name' => 'Farmer'],
            ['id' => 2, 'municipality_id' => 2, 'first_name' => 'Foreign', 'last_name' => 'Farmer'],
            ['id' => 3, 'municipality_id' => 1, 'first_name' => 'Another', 'last_name' => 'Farmer'],
        ]);
        foreach ([1, 2] as $id) {
            FarmPlot::create(['farmer_id' => $id, 'name' => 'Test parcel '.$id, 'color' => '#123456', 'area_ha' => 1.2,
                'polygon_json' => [['lat' => 15.68, 'lng' => 120.62], ['lat' => 15.68, 'lng' => 120.63], ['lat' => 15.69, 'lng' => 120.63]]]);
        }
    }
}
