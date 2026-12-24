<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Farmer;
use App\Models\Municipality;
use App\Models\Province;
use App\Models\User;
use App\Modules\Assistant\Application\AssistantConversationContext;
use App\Modules\Assistant\Infrastructure\OfficeHelpAgent;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Full migrated synthetic schema exercises lookup, selection, local reading and scope reset. */
final class AssistantFarmerDossierConversationTest extends TestCase
{
    use DatabaseTransactions;

    private User $staff;

    private Farmer $farmer;

    private Farmer $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-11-25 04:00:00', 'UTC'));
        config(['cache.default' => 'array', 'session.driver' => 'array', 'assistant.enabled' => true]);
        Http::fake();
        Http::preventStrayRequests();
        OfficeHelpAgent::fake()->preventStrayPrompts();

        $province = Province::withoutEvents(fn () => Province::create(['name' => 'Synthetic dossier province', 'is_active' => true]));
        $own = $this->municipality($province, 'Synthetic dossier town');
        $other = $this->municipality($province, 'Foreign dossier town');
        $this->staff = User::withoutEvents(fn () => User::create(['name' => 'Synthetic dossier staff',
            'email' => 'dossier-flow@example.test', 'password' => 'not-a-login-password',
            'role' => User::ROLE_MUNICIPAL_STAFF, 'municipality_id' => $own->id, 'is_active' => true]));
        $this->farmer = $this->farmer($own, 'DossierFixture');
        $this->foreign = $this->farmer($other, 'ForeignFixture');
        $this->actingAs($this->staff)->withSession(['dossier-fixture' => 'synthetic']);
    }

    public function test_natural_request_selects_a_farmer_reads_full_local_record_and_returns_to_office_scope(): void
    {
        $search = $this->ask('Tell me everything about farmer Juan DossierFixture')
            ->assertOk()->assertJsonPath('report', 'farmer-search')->assertJsonCount(1, 'actions')
            ->assertSee('Juan DossierFixture')->assertDontSee('ForeignFixture')->assertDontSee('private-dossier-contact');
        $choice = $search->json('actions.0.choice');
        $this->assertIsString($choice);
        $this->assertArrayNotHasKey('farmer_id', $search->json('actions.0'));

        $selected = $this->ask('Show the selected farmer', ['choice' => $choice])
            ->assertOk()->assertJsonPath('source', 'records')->assertJsonPath('report', 'farmer')
            ->assertSee('Juan DossierFixture')->assertDontSee('ForeignFixture')
            ->assertDontSee('private-dossier-contact')->assertDontSee('1960-02-03');
        $full = $this->ask('Show all their records', ['context' => $selected->json('context')])
            ->assertOk()->assertJsonPath('report', 'farmer')->assertSee('Juan DossierFixture')
            ->assertDontSee('private-dossier-contact')->assertDontSee('1960-02-03');
        $references = app(AssistantConversationContext::class)->read($this->staff, session()->getId(), $full->json('context'));
        $this->assertSame($this->farmer->id, $references['farmer_id']);
        $this->assertArrayNotHasKey('message', $references);
        $this->assertArrayNotHasKey('search', $references);

        $overview = $this->ask('Read all our LGU records', ['context' => $full->json('context')])
            ->assertOk()->assertJsonPath('report', 'summary')->assertJsonPath('source', 'records')
            ->assertDontSee('ForeignFixture')->assertDontSee('private-dossier-contact');
        $overviewReferences = app(AssistantConversationContext::class)->read($this->staff, session()->getId(), $overview->json('context'));
        $this->assertNull($overviewReferences['farmer_id']);
        $this->assertLessThanOrEqual(6000, mb_strlen($full->json('answer')));
        $this->assertLessThanOrEqual(6000, mb_strlen($overview->json('answer')));

        $this->ask('Show all records for farmer Juan ForeignFixture')->assertOk()
            ->assertJsonPath('report', 'farmer-search')->assertJsonCount(0, 'actions')->assertDontSee('ForeignFixture');
        OfficeHelpAgent::assertNeverPrompted();
        Http::assertNothingSent();
        $this->assertNull(Cache::get('assistant:requests:day:'.now('UTC')->format('Ymd')));
        $audit = AuditLog::where('module', 'Office Assistant')->get()->toJson();
        foreach (['DossierFixture', 'ForeignFixture', 'private-dossier-contact', '1960-02-03'] as $value) {
            $this->assertStringNotContainsString($value, $audit);
        }
    }

    public function test_natural_identifier_lookup_does_not_disclose_whether_an_out_of_scope_farmer_exists(): void
    {
        $foreign = $this->ask('Show the full record of farmer '.$this->foreign->agri_gov_id)->assertNotFound();
        $missing = $this->ask('Show the full record of farmer AGRI-F-999999')->assertNotFound();
        $this->assertSame($foreign->json('message'), $missing->json('message'));
        OfficeHelpAgent::assertNeverPrompted();
        Http::assertNothingSent();
    }

    private function ask(string $message, array $extra = []): TestResponse
    {
        $this->withCredentials()->withCookie(config('session.cookie'), session()->getId());

        return $this->postJson(route('assistant.message'), array_replace(['message' => $message, 'module' => 'farmers'], $extra));
    }

    private function municipality(Province $province, string $name): Municipality
    {
        return Municipality::withoutEvents(fn () => Municipality::create(['name' => $name, 'province' => $province->name,
            'province_id' => $province->id, 'is_active' => true]));
    }

    private function farmer(Municipality $municipality, string $lastName): Farmer
    {
        return Farmer::withoutEvents(fn () => Farmer::create(['municipality_id' => $municipality->id,
            'first_name' => 'Juan', 'last_name' => $lastName, 'farm_area_ha' => 1.5,
            'contact_number' => 'private-dossier-contact', 'date_of_birth' => '1960-02-03']));
    }
}
