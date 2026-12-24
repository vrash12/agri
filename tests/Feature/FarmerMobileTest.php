<?php

namespace Tests\Feature;

use App\Models\FarmerPortalAccount;
use App\Models\User;
use App\Modules\Farmers\Application\FarmerMobileSessions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class FarmerMobileTest extends TestCase
{
    private string $password;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:', 'cache.default' => 'array',
            'session.driver' => 'array', 'session.idle_timeout' => 15, 'auth.defaults.guard' => 'web',
            'farmer_mobile.enabled' => true, 'app.url' => 'http://localhost', 'lgu_websites.domain' => null]);
        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        Http::fake();
        Http::preventStrayRequests();
        $this->password = bin2hex(random_bytes(16));
        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(8, 0));
        $this->fixtures();
    }

    public function test_sign_in_issues_a_hashed_expiring_mobile_only_token_without_browser_authentication(): void
    {
        $response = $this->signIn()->assertOk()->assertJsonPath('token_type', 'Bearer');
        $plain = $response->json('token');
        $stored = PersonalAccessToken::firstOrFail();
        $this->assertSame(hash('sha256', explode('|', $plain)[1]), $stored->token);
        $this->assertSame(['farmer:read', 'farmer-session:1'], $stored->abilities);
        $this->assertEquals(now()->addHours(8), $stored->expires_at);
        $this->assertGuest('web');
        $this->assertGuest('farmer');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertFalse($response->headers->has('Set-Cookie'));
        foreach ([$plain, $this->password, explode('|', $plain)[1]] as $secret) {
            $this->assertStringNotContainsString($secret, DB::table('audit_logs')->get()->toJson());
        }
        $this->getJson('/api/user', $this->headers($plain))->assertUnauthorized();
        Http::assertNothingSent();
    }

    public function test_dashboard_and_pages_enforce_farmer_and_municipality_scope_and_limit_private_fields(): void
    {
        $token = $this->signIn()->assertOk()->json('token');
        $before = $this->operationalRows();
        $dashboard = $this->getJson('/api/farmer-mobile/dashboard?farmer_id=2&municipality_id=2', $this->headers($token))->assertOk()
            ->assertJsonPath('profile.name', 'Sample Farmer')->assertJsonPath('totals.parcels', 1)
            ->assertJsonPath('totals.area_ha', 1.25)->assertJsonPath('totals.assistance', 1)->assertJsonPath('totals.harvests', 1)
            ->assertJsonPath('recent_assistance.0.item', 'Own seed')->assertJsonPath('recent_harvests.0.parcel', 'Own field');
        $this->assertStringContainsString('no-store', $dashboard->headers->get('Cache-Control'));
        foreach (['dashboard', 'profile', 'parcels', 'assistance', 'harvests'] as $page) {
            $response = $this->getJson('/api/farmer-mobile/'.$page, $this->headers($token))->assertOk();
            foreach (['Other farmer', 'Other field', 'Wrong municipality', 'Private phone', 'Private RSBSA', 'Private map token', 'date_of_birth', 'activation_code_hash', 'password', 'polygon_json'] as $private) {
                $this->assertStringNotContainsString($private, $response->getContent());
            }
        }
        $this->getJson('/api/farmer-mobile/parcels', $this->headers($token))->assertJsonPath('data.0.crops.0.crop', 'Rice / Palay')->assertJsonPath('crop_year', 2026);
        $this->assertSame($before, $this->operationalRows());
    }

    public function test_broken_harvest_links_do_not_reveal_another_farmers_parcel_name(): void
    {
        DB::table('harvest_records')->where('id', 1)->update(['farm_plot_id' => 2]);
        $token = $this->signIn()->assertOk()->json('token');
        $this->getJson('/api/farmer-mobile/harvests', $this->headers($token))->assertOk()->assertJsonPath('data.0.parcel', null)->assertDontSee('Other field');
    }

    public function test_record_pages_are_bounded_and_invalid_pages_are_rejected(): void
    {
        for ($i = 0; $i < 18; $i++) {
            DB::table('rice_seed_distributions')->insert(['municipality_id' => 1, 'farmer_id' => 1, 'date_received' => '2026-09-01', 'seed_variety_claimed' => 'Sample extra']);
        }
        $token = $this->signIn()->assertOk()->json('token');
        $this->getJson('/api/farmer-mobile/assistance', $this->headers($token))->assertOk()->assertJsonCount(15, 'data')->assertJsonPath('next_page', 2);
        $this->getJson('/api/farmer-mobile/assistance?page=2', $this->headers($token))->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('next_page', null);
        foreach (['0', '-1', '10001', 'x', '1.5', '%5B%5D'] as $page) {
            $this->getJson('/api/farmer-mobile/assistance?page='.$page, $this->headers($token))->assertUnprocessable();
        }
        $this->getJson('/api/farmer-mobile/farmers', $this->headers($token))->assertNotFound();
    }

    public function test_missing_data_stays_unknown_and_empty_registry_has_zero_records_only(): void
    {
        DB::table('harvest_records')->where('id', 1)->update(['quantity' => null, 'quantity_unit' => null, 'harvest_year' => null]);
        DB::table('rice_seed_distributions')->where('id', 1)->update(['kgs_received' => 0]);
        $token = $this->signIn()->assertOk()->json('token');
        $this->getJson('/api/farmer-mobile/harvests', $this->headers($token))->assertJsonPath('data.0.quantity', null)->assertJsonPath('data.0.unit', null)->assertJsonPath('data.0.year', null);
        $this->getJson('/api/farmer-mobile/assistance', $this->headers($token))->assertJsonPath('data.0.quantity', 0);
        DB::table('parcel_crop_seasons')->where('farm_plot_id', 1)->delete();
        DB::table('farm_plots')->where('id', 1)->delete();
        $this->getJson('/api/farmer-mobile/dashboard', $this->headers($token))->assertJsonPath('totals.parcels', 0)->assertJsonPath('totals.area_ha', null);
    }

    public function test_cookie_and_office_token_do_not_authorize_farmer_api(): void
    {
        $this->actingAs(FarmerPortalAccount::findOrFail(1), 'farmer')->getJson('/api/farmer-mobile/dashboard')->assertUnauthorized();
        Auth::guard('farmer')->logout();
        $user = User::create(['name' => 'Sample staff', 'email' => 'mobile-test@example.test', 'password' => Hash::make($this->password), 'role' => 'municipal_staff', 'municipality_id' => 1, 'is_active' => true]);
        $officeToken = $user->createToken('test-office')->plainTextToken;
        $this->getJson('/api/farmer-mobile/profile', $this->headers($officeToken))->assertUnauthorized();
        $this->assertNotNull(PersonalAccessToken::findToken($officeToken));
        $this->getJson('/api/farmer-mobile/dashboard?token='.$officeToken)->assertUnauthorized();
    }

    public function test_reset_disable_transfer_and_inactive_scope_revoke_access(): void
    {
        foreach ([['farmer_portal_accounts', ['session_version' => 2], ['session_version' => 1]],
            ['farmer_portal_accounts', ['is_active' => false], ['is_active' => true]],
            ['farmer_portal_accounts', ['activated_at' => null], ['activated_at' => now()]],
            ['farmers', ['municipality_id' => 2], ['municipality_id' => 1]],
            ['municipalities', ['is_active' => false], ['is_active' => true]],
            ['provinces', ['is_active' => false], ['is_active' => true]]] as [$table, $invalid, $restore]) {
            $token = $this->signIn()->assertOk()->json('token');
            DB::table($table)->where('id', 1)->update($invalid);
            $this->getJson('/api/farmer-mobile/dashboard', $this->headers($token))->assertUnauthorized();
            $this->assertNull(PersonalAccessToken::findToken($token));
            DB::table($table)->where('id', 1)->update($restore);
        }
    }

    public function test_idle_and_absolute_expiry_are_checked_before_any_record_response(): void
    {
        $idle = $this->signIn()->assertOk()->json('token');
        $this->travel(15)->minutes();
        $this->getJson('/api/farmer-mobile/profile', $this->headers($idle))->assertUnauthorized();
        $expired = $this->signIn()->assertOk()->json('token');
        PersonalAccessToken::findToken($expired)->forceFill(['expires_at' => now()->subSecond()])->save();
        $this->getJson('/api/farmer-mobile/profile', $this->headers($expired))->assertUnauthorized();
    }

    public function test_logout_only_revokes_current_mobile_session_and_login_caps_device_sessions(): void
    {
        $tokens = [];
        for ($i = 0; $i < 4; $i++) {
            $tokens[] = $this->signIn()->assertOk()->json('token');
        }
        $this->assertSame(3, PersonalAccessToken::where('name', FarmerMobileSessions::NAME)->count());
        $this->getJson('/api/farmer-mobile/profile', $this->headers($tokens[0]))->assertUnauthorized();
        $this->postJson('/api/farmer-mobile/logout', [], $this->headers($tokens[3]))->assertNoContent();
        $this->getJson('/api/farmer-mobile/profile', $this->headers($tokens[3]))->assertUnauthorized();
        $this->getJson('/api/farmer-mobile/profile', $this->headers($tokens[2]))->assertOk();
    }

    public function test_disabled_feature_and_tenant_hosts_do_not_offer_the_mobile_api(): void
    {
        config(['farmer_mobile.enabled' => false]);
        $this->signIn()->assertNotFound();
        $this->getJson('/api/farmer-mobile/dashboard')->assertNotFound();
        config(['farmer_mobile.enabled' => true, 'lgu_websites.domain' => 'example.test', 'app.url' => 'https://example.test']);
        $this->getJson('https://sample.example.test/api/farmer-mobile/dashboard')->assertNotFound();
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_bad_login_is_generic_throttled_and_does_not_issue_sessions(): void
    {
        $known = $this->postJson('/api/farmer-mobile/login', ['login_id' => 'AGRI-F-000001', 'password' => 'wrong']);
        $unknown = $this->postJson('/api/farmer-mobile/login', ['login_id' => 'AGRI-F-999999', 'password' => 'wrong']);
        $known->assertUnprocessable();
        $this->assertSame($known->json('errors'), $unknown->json('errors'));
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/farmer-mobile/login', ['login_id' => 'AGRI-F-000001', 'password' => 'wrong'])->assertUnprocessable();
        }
        $this->signIn()->assertUnprocessable();
        $this->assertSame(0, PersonalAccessToken::count());
    }

    private function signIn()
    {
        return $this->postJson('/api/farmer-mobile/login', ['login_id' => 'AGRI-F-000001', 'password' => $this->password]);
    }

    private function headers(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    private function operationalRows(): array
    {
        return array_map(fn ($table) => DB::table($table)->orderBy('id')->get()->toJson(), ['farmers', 'farm_plots', 'harvest_records', 'rice_seed_distributions']);
    }

    private function fixtures(): void
    {
        DB::table('provinces')->insert(['id' => 1, 'name' => 'Sample province', 'is_active' => true]);
        foreach ([1, 2] as $id) {
            DB::table('municipalities')->insert(['id' => $id, 'name' => 'Sample town '.$id, 'province_id' => 1, 'is_active' => true]);
        }
        foreach ([1 => 1, 2 => 1, 3 => 2] as $id => $municipality) {
            DB::table('farmers')->insert(['id' => $id, 'municipality_id' => $municipality, 'first_name' => $id === 1 ? 'Sample' : 'Other farmer', 'last_name' => 'Farmer',
                'rsbsa_no' => 'Private RSBSA '.$id, 'contact_number' => 'Private phone', 'public_map_token' => 'Private map token '.$id]);
            DB::table('farm_plots')->insert(['id' => $id, 'farmer_id' => $id, 'name' => $id === 1 ? 'Own field' : 'Other field', 'area_ha' => 1.25, 'color' => '#236344', 'polygon_json' => '[]']);
        }
        foreach ([[1, 1, 1, 'Own seed'], [2, 1, 2, 'Other farmer'], [3, 2, 1, 'Wrong municipality']] as [$id, $municipality, $farmer, $label]) {
            DB::table('rice_seed_distributions')->insert(['id' => $id, 'municipality_id' => $municipality, 'farmer_id' => $farmer, 'seed_variety_claimed' => $label, 'date_received' => '2026-10-10', 'input_category' => 'rice_seed', 'kgs_received' => 20, 'quantity_unit' => 'kg']);
            DB::table('harvest_records')->insert(['id' => $id, 'municipality_id' => $municipality, 'farmer_id' => $farmer, 'farm_plot_id' => $farmer, 'commodity' => 'rice', 'date_harvested' => '2026-10-01', 'harvest_year' => 2026, 'season' => 'wet', 'quantity' => 100, 'quantity_unit' => 'kg']);
        }
        DB::table('parcel_crop_seasons')->insert(['municipality_id' => 1, 'farm_plot_id' => 1, 'crop_year' => 2026, 'season' => 'wet', 'crop' => 'rice']);
        FarmerPortalAccount::create(['id' => 1, 'farmer_id' => 1, 'municipality_id' => 1, 'login_id' => 'AGRI-F-000001', 'password' => Hash::make($this->password), 'activated_at' => now(), 'is_active' => true, 'session_version' => 1]);
    }
}
