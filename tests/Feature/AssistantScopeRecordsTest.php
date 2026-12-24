<?php

namespace Tests\Feature;

use App\Models\Farmer;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\Region;
use App\Models\User;
use App\Modules\Assistant\Infrastructure\OfficeHelpAgent;
use App\Modules\Reporting\Application\AssistantScopeRecords;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AssistantScopeRecordsTest extends TestCase
{
    use DatabaseTransactions;

    private Municipality $own;

    private Municipality $foreign;

    private Farmer $farmer;

    private Farmer $foreignFarmer;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        config(['assistant.enabled' => true, 'cache.default' => 'array', 'ai.providers.openai.key' => '']);
        $region = Region::withoutEvents(fn () => Region::create(['name' => 'Synthetic region', 'code' => 'scope-test', 'is_active' => true]));
        $province = Province::withoutEvents(fn () => Province::create(['name' => 'Own province', 'region_id' => $region->id, 'is_active' => true]));
        $foreignProvince = Province::withoutEvents(fn () => Province::create(['name' => 'Other province', 'is_active' => true]));
        $this->own = $this->office($province, 'Own LGU');
        $this->foreign = $this->office($foreignProvince, 'Foreign LGU');
        $this->farmer = $this->farmer($this->own->id);
        $this->foreignFarmer = $this->farmer($this->foreign->id);
        $this->staff = $this->user(User::ROLE_MUNICIPAL_STAFF);
        Http::preventStrayRequests();
        OfficeHelpAgent::fake()->preventStrayPrompts();
    }

    public function test_overview_reads_real_scoped_totals_without_private_values_or_provider_calls(): void
    {
        foreach ([$this->own, $this->foreign] as $office) {
            $this->profile($office->id);
            $this->climate($office->id, '2026-03-15');
        }
        $ownPlot = $this->plot($this->farmer->id);
        $foreignPlot = $this->plot($this->foreignFarmer->id);
        $this->field($ownPlot, $this->farmer->id, $this->own->id);
        $this->field($ownPlot, $this->farmer->id, $this->own->id);
        $this->field($foreignPlot, $this->foreignFarmer->id, $this->foreign->id);
        $this->field($ownPlot, $this->farmer->id, $this->own->id, 2025);
        $this->climate($this->own->id, '2025-12-31');
        $this->climate($this->own->id, '2027-01-01');
        DB::enableQueryLog();
        $lines = $this->read();
        $this->assertCount(3, $lines);
        $this->assertStringContainsString('1 active office, 1 configured profile, 1 published page', $lines[0]);
        $this->assertStringContainsString('crop year 2026: 2 saved observations on 1 parcel', $lines[1]);
        $this->assertStringContainsString('archived checks, not live field conditions', $lines[1]);
        $this->assertStringContainsString('observed in 2026: 1 saved office assessment', $lines[2]);
        $this->assertStringContainsString('not unique events or a live risk assessment', $lines[2]);
        $this->assertStringNotContainsString('PRIVATE-', implode(' ', $lines));
        foreach (DB::getQueryLog() as $query) {
            if (str_contains($query['query'], 'from "parcel_field_assessments"') || str_contains($query['query'], 'from "climate_risk_assessments"')) {
                $this->assertStringContainsString('count(', $query['query']);
                $this->assertStringNotContainsString('"evidence"', $query['query']);
                $this->assertStringNotContainsString('"notes"', $query['query']);
            }
        }
        OfficeHelpAgent::assertNeverPrompted();
        Http::assertNothingSent();
        $this->assertNull(Cache::get('assistant:requests:day:'.now('UTC')->format('Ymd')));
    }

    public function test_field_links_require_both_the_current_farmer_and_exact_lgu_even_for_owner(): void
    {
        $plot = $this->plot($this->farmer->id);
        $foreignPlot = $this->plot($this->foreignFarmer->id);
        $sameOfficeFarmer = $this->farmer($this->own->id);
        $this->field($plot, $this->farmer->id, $this->own->id);
        $this->field($foreignPlot, $this->foreignFarmer->id, $this->foreign->id);
        $this->field($plot, $sameOfficeFarmer->id, $this->own->id);
        $this->field($plot, $this->foreignFarmer->id, $this->own->id);
        $this->field($plot, $this->farmer->id, $this->foreign->id);
        $this->field($foreignPlot, $this->foreignFarmer->id, $this->own->id);

        $this->assertStringContainsString('1 saved observation on 1 parcel', $this->read()[1]);
        $this->assertStringContainsString('2 saved observations on 2 parcels', $this->read($this->user(User::ROLE_SYSTEM_OWNER))[1]);
    }

    public function test_province_region_and_owner_keep_their_existing_scope(): void
    {
        $peer = $this->office(Province::findOrFail($this->own->province_id), 'Peer LGU');
        foreach ([$this->own, $peer, $this->foreign] as $office) {
            $this->profile($office->id);
            $this->climate($office->id, '2026-11-25');
        }
        foreach ([[User::ROLE_MUNICIPAL_STAFF, 1], [User::ROLE_SUPER_ADMIN, 2], [User::ROLE_PROVINCIAL_STAFF, 2], [User::ROLE_REGIONAL_HEAD, 2], [User::ROLE_SYSTEM_OWNER, 3]] as [$role, $count]) {
            $lines = $this->read($this->user($role));
            $this->assertStringContainsString($count.' active office', $lines[0]);
            $this->assertStringContainsString($count.' saved office assessment', $lines[2]);
        }
    }

    public function test_profiles_exclude_inactive_offices_and_inactive_supervising_provinces(): void
    {
        $this->profile($this->own->id);
        $inactive = $this->office(Province::findOrFail($this->own->province_id), 'Inactive LGU', false);
        $this->profile($inactive->id);
        $inactiveProvince = Province::withoutEvents(fn () => Province::create(['name' => 'Inactive province', 'is_active' => false]));
        $inactiveProvinceOffice = $this->office($inactiveProvince, 'Inactive province LGU');
        $this->profile($inactiveProvinceOffice->id);
        $lines = $this->read($this->user(User::ROLE_SYSTEM_OWNER));
        $this->assertStringContainsString('2 active offices, 1 configured profile, 1 published page', $lines[0]);
    }

    public function test_absent_optional_sources_are_unavailable_not_zero(): void
    {
        Schema::drop('parcel_field_assessments');
        Schema::drop('climate_risk_assessment_plots');
        Schema::drop('climate_risk_assessments');
        Schema::drop('municipality_websites');
        $lines = $this->read();
        $this->assertStringContainsString('public website records unavailable', $lines[0]);
        $this->assertStringContainsString('unavailable', $lines[1]);
        $this->assertStringContainsString('unavailable', $lines[2]);
        $this->assertStringNotContainsString('0 saved', implode(' ', $lines));
        Schema::drop('municipality_profiles');
        $this->assertSame('LGU setup: unavailable in this installation.', $this->read()[0]);
    }

    public function test_denied_roles_do_not_query_any_operational_source(): void
    {
        foreach ([$this->user(User::ROLE_PROVINCIAL_VET), $this->user(User::ROLE_SUPER_ADMIN, ['visitor_mode' => true, 'province_id' => null]),
            $this->user(User::ROLE_GIS_EVALUATOR), $this->user(User::ROLE_MUNICIPAL_STAFF, ['is_active' => false])] as $user) {
            DB::enableQueryLog();
            DB::flushQueryLog();
            try {
                $this->read($user);
                $this->fail('Unauthorized overview returned.');
            } catch (AuthorizationException $exception) {
                $this->assertSame(403, $exception->status() ?? 403);
            }
            foreach (DB::getQueryLog() as $query) {
                foreach (['municipality_profiles', 'municipality_websites', 'parcel_field_assessments', 'climate_risk_assessments', 'farm_plots', 'farmers'] as $table) {
                    $this->assertStringNotContainsString('from "'.$table.'"', $query['query']);
                }
            }
        }
    }

    public function test_invalid_year_fails_before_operational_queries(): void
    {
        DB::enableQueryLog();
        try {
            app(AssistantScopeRecords::class)->lines($this->staff, 2101);
            $this->fail('Invalid year was accepted.');
        } catch (HttpException $exception) {
            $this->assertSame(422, $exception->getStatusCode());
        }
        $this->assertEmpty(array_filter(DB::getQueryLog(), fn ($query) => str_contains($query['query'], 'parcel_field_assessments')));
    }

    private function read(?User $user = null): array
    {
        return app(AssistantScopeRecords::class)->lines($user ?? $this->staff, 2026);
    }

    private function office(Province $province, string $name, bool $active = true): Municipality
    {
        return Municipality::withoutEvents(fn () => Municipality::create(['name' => $name, 'province' => $province->name, 'province_id' => $province->id, 'is_active' => $active]));
    }

    private function farmer(int $municipality): Farmer
    {
        return Farmer::withoutEvents(fn () => Farmer::create(['municipality_id' => $municipality, 'first_name' => 'PRIVATE-FARMER-NAME', 'last_name' => 'Fixture']));
    }

    private function user(string $role, array $extra = []): User
    {
        return User::withoutEvents(fn () => User::create(array_replace([
            'name' => 'Synthetic reviewer', 'email' => bin2hex(random_bytes(8)).'@example.test', 'password' => 'unused-test-value', 'role' => $role,
            'is_active' => true, 'visitor_mode' => false,
            'municipality_id' => in_array($role, [User::ROLE_MUNICIPAL_STAFF, User::ROLE_MUNICIPAL_HEAD], true) ? $this->own->id : null,
            'province_id' => in_array($role, [User::ROLE_SUPER_ADMIN, User::ROLE_PROVINCIAL_STAFF, User::ROLE_PROVINCIAL_VET], true) ? $this->own->province_id : null,
            'region_id' => $role === User::ROLE_REGIONAL_HEAD ? Province::findOrFail($this->own->province_id)->region_id : null,
        ], $extra)));
    }

    private function profile(int $municipality): void
    {
        DB::table('municipality_profiles')->insert(['municipality_id' => $municipality, 'office_name' => 'PRIVATE-OFFICE', 'logo_path' => 'PRIVATE-PATH']);
        DB::table('municipality_websites')->insert(['municipality_id' => $municipality, 'slug' => 'scope-test-'.$municipality, 'headline' => 'PRIVATE-DRAFT', 'is_published' => true]);
    }

    private function plot(int $farmer): int
    {
        return DB::table('farm_plots')->insertGetId(['farmer_id' => $farmer, 'name' => 'PRIVATE-PLOT', 'polygon_json' => '[]']);
    }

    private function field(int $plot, int $farmer, int $municipality, int $year = 2026): void
    {
        DB::table('parcel_field_assessments')->insert(['farm_plot_id' => $plot, 'farmer_id' => $farmer, 'municipality_id' => $municipality,
            'crop_year' => $year, 'season' => 'wet', 'crop' => 'rice', 'observed_on' => $year.'-09-01', 'context_fingerprint' => str_repeat('a', 64),
            'evidence' => json_encode(['follow_up_notes' => 'PRIVATE-FIELD-NOTES'])]);
    }

    private function climate(int $municipality, string $observed): void
    {
        DB::table('climate_risk_assessments')->insert(['municipality_id' => $municipality, 'area_key' => 'fixture-'.DB::table('climate_risk_assessments')->count(),
            'risk_level' => 'watch', 'drought_status' => 'dry_condition', 'observed_on' => $observed, 'valid_until' => $observed,
            'source_type' => 'office', 'source_label' => 'PRIVATE-SOURCE', 'notes' => 'PRIVATE-CLIMATE-NOTES']);
    }
}
