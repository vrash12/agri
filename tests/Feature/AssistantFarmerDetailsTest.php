<?php

namespace Tests\Feature;

use App\Models\Farmer;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\User;
use App\Modules\Assistant\Infrastructure\OfficeHelpAgent;
use App\Modules\Reporting\Application\AssistantFarmerDetails;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\ProvinceScopeSchema;
use Tests\TestCase;

class AssistantFarmerDetailsTest extends TestCase
{
    use ProvinceScopeSchema;

    private Farmer $farmer;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array']);
        DB::purge('sqlite');
        $this->createSchema();
        Schema::table('users', fn (Blueprint $t) => $t->boolean('visitor_mode')->default(false));
        Schema::table('farmers', function (Blueprint $t) {
            $t->string('ecosystem')->nullable();
            $t->string('rsbsa_no')->nullable();
            $t->string('contact_number')->nullable();
            $t->date('date_of_birth')->nullable();
        });
        $province = Province::withoutEvents(fn () => Province::create(['name' => 'Sample Province', 'is_active' => true]));
        foreach ([1 => 'Sample Town', 2 => 'Other Town'] as $id => $name) {
            Municipality::withoutEvents(fn () => Municipality::create(['id' => $id, 'name' => $name, 'province_id' => $province->id, 'province' => $province->name, 'is_active' => true]));
        }
        $this->staff = User::create(['name' => 'Sample staff', 'email' => 'staff@example.test', 'password' => 'unused-test-value', 'role' => User::ROLE_MUNICIPAL_STAFF, 'municipality_id' => 1, 'is_active' => true]);
        $this->farmer = Farmer::withoutEvents(fn () => Farmer::create(['municipality_id' => 1, 'first_name' => 'Sample', 'last_name' => 'Farmer', 'farm_location' => 'Sample Barangay', 'ecosystem' => 'Irrigated lowland', 'rsbsa_no' => 'private-rsbsa-reference', 'ffrs' => 'private-ffrs-reference', 'contact_number' => 'private-contact', 'date_of_birth' => '1977-02-13']));
        Farmer::withoutEvents(fn () => Farmer::create(['municipality_id' => 2, 'first_name' => 'Other', 'last_name' => 'Farmer']));
        Http::fake();
        Http::preventStrayRequests();
        OfficeHelpAgent::fake()->preventStrayPrompts();
    }

    public function test_reads_linked_sources_with_exact_farmer_ownership_and_no_private_values_or_provider_calls(): void
    {
        $this->optionalSchema();
        $this->fixtureSources();
        // An owner may see both towns; the selected person's dossier must still exclude corrupt links.
        $this->staff->forceFill(['role' => User::ROLE_SYSTEM_OWNER, 'municipality_id' => null])->save();
        $result = app(AssistantFarmerDetails::class)->read($this->staff, $this->farmer, 2026);
        $text = implode("\n", $result['items']);
        $this->assertStringContainsString('Recorded farm location: Sample Barangay', $text);
        $this->assertStringContainsString('Recorded ecosystem: Irrigated lowland', $text);
        $this->assertStringContainsString('RSBSA recorded; FFRS recorded', $text);
        $this->assertStringContainsString('Linked workbook rows: 4 (1 active, 1 Outside LGU, 1 Delisted, 1 with an unrecognized status)', $text);
        $this->assertStringContainsString('Cooperative memberships: 1 linked cooperative — Sample cooperative', $text);
        $this->assertStringContainsString('Directly linked machinery: 2 assets (1 available, 1 with an unrecognized availability status)', $text);
        $this->assertStringContainsString('Field checks for 2026: 4 saved checks on 1 parcel', $text);
        $this->assertStringContainsString('1 marked open, 1 marked completed, 0 status not recognized', $text);
        foreach (['private-rsbsa-reference', 'private-ffrs-reference', 'private-contact', '1977-02-13', 'private-source-payload', 'private-note', 'Other cooperative', 'Private plot name'] as $private) {
            $this->assertStringNotContainsString($private, json_encode($result));
        }
        $this->assertCount(3, $result['limitations']);
        $this->assertLessThanOrEqual(2500, mb_strlen($text));
        OfficeHelpAgent::assertNeverPrompted();
        Http::assertNothingSent();
    }

    public function test_missing_optional_sources_and_columns_are_unavailable_not_zero(): void
    {
        Schema::table('farmers', function (Blueprint $t) {
            $t->dropColumn(['ecosystem', 'rsbsa_no']);
        });
        $text = implode("\n", app(AssistantFarmerDetails::class)->read($this->staff, $this->farmer, 2026)['items']);
        foreach (['Recorded ecosystem', 'Linked workbook rows', 'Cooperative memberships', 'Directly linked machinery', 'Field checks for 2026'] as $label) {
            $this->assertStringContainsString($label.': unavailable in this installation', $text);
        }
        $this->assertStringContainsString('RSBSA unavailable in this installation', $text);
        $this->assertStringNotContainsString('0 assets', $text);
        $this->assertStringNotContainsString('0 saved checks', $text);
    }

    public function test_bounds_cooperative_names_and_treats_unknown_profile_values_as_not_recorded(): void
    {
        $this->optionalSchema();
        $this->farmer->forceFill(['farm_location' => ' UNKNOWN ', 'ecosystem' => ' ', 'rsbsa_no' => ' ', 'ffrs' => null])->save();
        for ($i = 1; $i <= 7; $i++) {
            DB::table('farmers_cooperatives')->insert(['id' => $i, 'municipality_id' => 1, 'name' => 'Cooperative '.$i]);
            DB::table('cooperative_farmer')->insert(['farmer_id' => $this->farmer->id, 'farmers_cooperative_id' => $i]);
        }
        $text = implode("\n", app(AssistantFarmerDetails::class)->read($this->staff, $this->farmer, 2026)['items']);
        $this->assertStringContainsString('Recorded farm location: not recorded', $text);
        $this->assertStringContainsString('Recorded ecosystem: not recorded', $text);
        $this->assertStringContainsString('RSBSA not recorded; FFRS not recorded', $text);
        $this->assertStringContainsString('7 linked cooperatives', $text);
        $this->assertStringContainsString('Cooperative 5', $text);
        $this->assertStringNotContainsString('Cooperative 6', $text);
        $this->assertStringContainsString('showing the first 5 names', $text);
    }

    public function test_rechecks_farmer_ownership_instead_of_trusting_stale_model(): void
    {
        DB::table('farmers')->where('id', $this->farmer->id)->update(['municipality_id' => 2]);
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('That farmer is unavailable in your permitted area.');
        app(AssistantFarmerDetails::class)->read($this->staff, $this->farmer, 2026);
    }

    public function test_unrecognized_field_status_and_season_remain_explicit(): void
    {
        $this->optionalSchema();
        DB::table('farm_plots')->insert(['id' => 1, 'farmer_id' => $this->farmer->id, 'polygon_json' => '[]']);
        $this->field(['status' => 'unsure']);
        $this->field(['season' => 'unknown', 'status' => 'completed']);
        $text = implode("\n", app(AssistantFarmerDetails::class)->read($this->staff, $this->farmer, 2026)['items']);
        $this->assertStringContainsString('2 saved checks on 1 parcel', $text);
        $this->assertStringContainsString('0 marked open, 0 marked completed, 1 status not recognized', $text);
        $this->assertStringContainsString('1 check has an unrecognized season', $text);
    }

    public function test_veterinary_account_cannot_read_farmer_context(): void
    {
        $this->staff->forceFill(['role' => User::ROLE_PROVINCIAL_VET, 'province_id' => 1, 'municipality_id' => null])->save();
        $this->expectException(AuthorizationException::class);
        app(AssistantFarmerDetails::class)->read($this->staff, $this->farmer, 2026);
    }

    public function test_visitor_account_cannot_read_farmer_context(): void
    {
        $this->staff->forceFill(['role' => User::ROLE_SUPER_ADMIN, 'visitor_mode' => true, 'municipality_id' => null])->save();
        $this->expectException(AuthorizationException::class);
        app(AssistantFarmerDetails::class)->read($this->staff, $this->farmer, 2026);
    }

    private function optionalSchema(): void
    {
        Schema::create('farmer_registry_source_rows', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('municipality_id');
            $t->unsignedBigInteger('farmer_id');
            $t->string('record_status')->nullable();
            $t->json('payload')->nullable();
        });
        Schema::create('farmers_cooperatives', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('municipality_id');
            $t->string('name');
        });
        Schema::create('cooperative_farmer', function (Blueprint $t) {
            $t->unsignedBigInteger('farmer_id');
            $t->unsignedBigInteger('farmers_cooperative_id');
        });
        Schema::create('agricultural_machineries', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('municipality_id');
            $t->unsignedBigInteger('farmer_id')->nullable();
            $t->string('availability_status')->nullable();
        });
        Schema::create('parcel_field_assessments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('municipality_id');
            $t->unsignedBigInteger('farmer_id');
            $t->unsignedBigInteger('farm_plot_id');
            $t->integer('crop_year');
            $t->string('season');
            $t->json('evidence');
        });
    }

    private function fixtureSources(): void
    {
        foreach (['active', 'outside_lgu', 'delisted', 'unknown'] as $status) {
            DB::table('farmer_registry_source_rows')->insert(['municipality_id' => 1, 'farmer_id' => $this->farmer->id, 'record_status' => $status, 'payload' => json_encode(['private-source-payload'])]);
        }
        DB::table('farmer_registry_source_rows')->insert(['municipality_id' => 2, 'farmer_id' => $this->farmer->id, 'record_status' => 'active']);
        DB::table('farmers_cooperatives')->insert([
            ['id' => 1, 'municipality_id' => 1, 'name' => 'Sample cooperative'],
            ['id' => 2, 'municipality_id' => 2, 'name' => 'Other cooperative'],
        ]);
        DB::table('cooperative_farmer')->insert([
            ['farmer_id' => $this->farmer->id, 'farmers_cooperative_id' => 1],
            ['farmer_id' => $this->farmer->id, 'farmers_cooperative_id' => 2],
        ]);
        DB::table('agricultural_machineries')->insert([
            ['municipality_id' => 1, 'farmer_id' => $this->farmer->id, 'availability_status' => 'available'],
            ['municipality_id' => 1, 'farmer_id' => $this->farmer->id, 'availability_status' => null],
            ['municipality_id' => 2, 'farmer_id' => $this->farmer->id, 'availability_status' => 'available'],
            ['municipality_id' => 1, 'farmer_id' => null, 'availability_status' => 'available'],
        ]);
        DB::table('farm_plots')->insert([
            ['id' => 1, 'farmer_id' => $this->farmer->id, 'name' => 'Private plot name', 'polygon_json' => '[]'],
            ['id' => 2, 'farmer_id' => 2, 'name' => 'Other plot', 'polygon_json' => '[]'],
        ]);
        $this->field(['season' => 'dry', 'status' => 'open']);
        $this->field(['season' => 'dry', 'status' => 'completed']);
        $this->field(['season' => 'wet', 'status' => 'completed']);
        $this->field(['season' => 'wet', 'status' => 'open']);
        $this->field(['municipality_id' => 2]);
        $this->field(['farmer_id' => 2]);
        $this->field(['farm_plot_id' => 2]);
        $this->field(['crop_year' => 2025]);
    }

    private function field(array $overrides): void
    {
        $status = $overrides['status'] ?? 'open';
        unset($overrides['status']);
        DB::table('parcel_field_assessments')->insert(array_replace([
            'municipality_id' => 1, 'farmer_id' => $this->farmer->id, 'farm_plot_id' => 1,
            'crop_year' => 2026, 'season' => 'dry', 'evidence' => json_encode(['follow_up_status' => $status, 'follow_up_notes' => 'private-note']),
        ], $overrides));
    }
}
