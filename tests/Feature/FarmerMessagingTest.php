<?php

namespace Tests\Feature;

use App\Models\FarmerConversation;
use App\Models\FarmerMessage;
use App\Models\FarmerPortalAccount;
use App\Models\LguAnnouncement;
use App\Models\User;
use App\Modules\Messaging\Application\FarmerMessaging;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Once;
use Tests\TestCase;

class FarmerMessagingTest extends TestCase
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
        $this->travelTo(now()->setDate(2026, 12, 7)->setTime(9, 0));
        $this->fixtures();
    }

    public function test_a_farmer_message_reaches_only_their_own_office_and_both_sides_see_unread_badges(): void
    {
        $this->portalLogin('AGRI-F-000001')->assertRedirect();
        $this->get(route('farmer-portal.messages'))->assertOk()->assertSee('Messages')->assertSee('Town A agriculture office');
        $this->post(route('farmer-portal.messages.send'), ['body' => 'Kailan po ang bigayan ng binhi?'])->assertRedirect(route('farmer-portal.messages'));
        $conversation = FarmerConversation::sole();
        $this->assertSame([1, 1, 'farmer'], [$conversation->farmer_id, $conversation->municipality_id, $conversation->last_sender]);

        // The farmer's own office sees it as unread, in the inbox, the badge and the alert count.
        $staff = User::findOrFail(1);
        $this->actingAs($staff)->get(route('farmer-messages.index'))->assertOk()
            ->assertSee('Juana Dela Cruz')->assertSee('Kailan po ang bigayan ng binhi?')->assertSee('New')->assertSee('data-nav-count="farmer-messages"', false);
        $this->getJson(route('farmer-messages.unread'))->assertOk()->assertJsonPath('unread', 1);

        // Another municipality's staff cannot find, open or answer it.
        $other = User::findOrFail(3);
        $this->actingAs($other)->get(route('farmer-messages.index'))->assertOk()->assertDontSee('Juana Dela Cruz')->assertDontSee('Kailan po');
        $this->get(route('farmer-messages.show', $conversation))->assertNotFound();
        $this->post(route('farmer-messages.reply', $conversation), ['body' => 'Intrusion'])->assertNotFound();
        $this->getJson(route('farmer-messages.updates', ['conversation' => $conversation, 'after' => 0]))->assertNotFound();
        $this->getJson(route('farmer-messages.unread'))->assertJsonPath('unread', 0);

        // Opening the thread clears the office's unread state; the reply is stored with its author.
        $this->actingAs($staff)->get(route('farmer-messages.show', $conversation))->assertOk()->assertSee('Kailan po ang bigayan ng binhi?');
        $this->getJson(route('farmer-messages.unread'))->assertJsonPath('unread', 0);
        $this->post(route('farmer-messages.reply', $conversation), ['body' => "Sa Biyernes po, alas-8.\nDalhin ang ID."])->assertRedirect(route('farmer-messages.show', $conversation));
        $reply = FarmerMessage::query()->latest('id')->firstOrFail();
        $this->assertSame(['staff', 1], [$reply->sender, $reply->sender_user_id]);
        $this->assertSame(0, FarmerMessage::query()->where('body', 'Intrusion')->count());

        // The farmer sees the office name (never the staff member's name) and an unread badge until opening it.
        $this->portalLogin('AGRI-F-000001');
        $this->get(route('farmer-portal.home'))->assertOk()->assertSee('1 new message')->assertSee('fp-nav-count', false);
        $this->get(route('farmer-portal.messages'))->assertOk()->assertSee('Sa Biyernes po, alas-8.')->assertSee('Town A agriculture office')->assertDontSee('Office Staff One');
        $this->get(route('farmer-portal.home'))->assertDontSee('1 new message');
        $this->assertSame(['messages' => 0, 'announcements' => 0], app(FarmerMessaging::class)->farmerUnread(FarmerPortalAccount::findOrFail(1)));
    }

    public function test_only_municipal_staff_and_head_of_the_farmers_lgu_can_read_or_answer(): void
    {
        $conversation = $this->conversationWithFarmerMessage();
        $this->actingAs(User::findOrFail(2))->get(route('farmer-messages.show', $conversation))->assertOk()->assertSee('Need help with my parcel');

        // Provincial staff, super admin, system owner, veterinary and evaluator accounts are denied.
        foreach ([4, 5, 6, 7, 8] as $id) {
            $user = User::findOrFail($id);
            $index = $this->actingAs($user)->get(route('farmer-messages.index'));
            $this->assertContains($index->getStatusCode(), [302, 403], 'index for '.$user->role);
            $this->assertStringNotContainsString('Need help with my parcel', (string) $index->getContent());
            $show = $this->get(route('farmer-messages.show', $conversation));
            $this->assertContains($show->getStatusCode(), [302, 403, 404], 'thread for '.$user->role);
            $this->assertStringNotContainsString('Need help with my parcel', (string) $show->getContent());
            $this->post(route('farmer-messages.reply', $conversation), ['body' => 'Not allowed']);
            $this->assertContains($this->get(route('lgu-announcements.index'))->getStatusCode(), [302, 403], 'announcements for '.$user->role);
            $this->assertSame(0, app(FarmerMessaging::class)->staffUnreadCount($user));
        }
        $this->assertSame(0, FarmerMessage::query()->where('body', 'Not allowed')->count());
        $this->assertSame(0, LguAnnouncement::count());
    }

    public function test_messages_are_validated_escaped_and_never_copied_into_the_audit_trail(): void
    {
        $this->portalLogin('AGRI-F-000001');
        $this->post(route('farmer-portal.messages.send'), ['body' => "   \n  "])->assertSessionHasErrors('body');
        $this->post(route('farmer-portal.messages.send'), ['body' => str_repeat('a', 2001)])->assertSessionHasErrors('body');
        $this->assertSame(0, FarmerMessage::count());

        $this->post(route('farmer-portal.messages.send'), ['body' => "<script>alert('x')</script>\u{0007} Secret parcel note"])->assertRedirect();
        $message = FarmerMessage::sole();
        $this->assertSame("<script>alert('x')</script> Secret parcel note", $message->body, 'control characters are removed, text is kept');
        $this->get(route('farmer-portal.messages'))->assertOk()->assertSee('&lt;script&gt;', false)->assertDontSee("<script>alert('x')</script>", false);
        $this->actingAs(User::findOrFail(1))->get(route('farmer-messages.show', FarmerConversation::sole()))->assertOk()
            ->assertSee('&lt;script&gt;', false)->assertDontSee("<script>alert('x')</script>", false);

        $audit = DB::table('audit_logs')->where('event', 'farmer_message_sent')->get();
        $this->assertCount(1, $audit);
        $this->assertStringNotContainsString('Secret parcel note', DB::table('audit_logs')->get()->toJson());
    }

    public function test_staff_can_start_a_conversation_only_with_farmers_of_their_own_municipality(): void
    {
        $staff = User::findOrFail(1);
        $this->actingAs($staff)->get(route('farmers.records', 1))->assertOk()->assertSee('Message farmer');
        $this->post(route('farmer-messages.start', 2))->assertRedirect();
        $this->assertSame(1, FarmerConversation::query()->where('farmer_id', 2)->where('municipality_id', 1)->count());
        // Repeating it reopens the same thread.
        $this->post(route('farmer-messages.start', 2))->assertRedirect();
        $this->assertSame(1, FarmerConversation::query()->where('farmer_id', 2)->count());
        $this->post(route('farmer-messages.start', 3))->assertNotFound();
        $this->assertSame(0, FarmerConversation::query()->where('farmer_id', 3)->count());
        // A farmer without an active portal account is flagged in the thread.
        $this->get(route('farmer-messages.show', FarmerConversation::query()->where('farmer_id', 2)->sole()))->assertOk()->assertSee('no active farmer portal account');
        // Oversight sees the record page without the messaging action.
        $this->actingAs(User::findOrFail(5))->get(route('farmers.records', 1))->assertOk()->assertDontSee('Message farmer');
    }

    public function test_announcements_reach_only_farmers_of_the_publishing_lgu_until_withdrawn_or_expired(): void
    {
        $staff = User::findOrFail(1);
        $this->actingAs($staff)->post(route('lgu-announcements.store'), [
            'title' => 'Rice seed release on Friday', 'body' => "Bring your farmer ID.\nVenue: municipal gym.", 'expires_on' => '2026-12-31',
        ])->assertRedirect(route('lgu-announcements.index'));
        $announcement = LguAnnouncement::sole();
        $this->assertSame([1, 1], [$announcement->municipality_id, $announcement->author_user_id]);
        $this->get(route('lgu-announcements.index'))->assertOk()->assertSee('Rice seed release on Friday')->assertSee('Visible to farmers');

        $this->portalLogin('AGRI-F-000001');
        $this->get(route('farmer-portal.home'))->assertOk()->assertSee('1 new announcement');
        $this->get(route('farmer-portal.announcements'))->assertOk()->assertSee('Rice seed release on Friday')->assertSee('Bring your farmer ID.');
        $this->get(route('farmer-portal.home'))->assertDontSee('1 new announcement');

        // Another LGU's farmer never sees it.
        $this->portalLogin('AGRI-F-000003');
        $this->get(route('farmer-portal.announcements'))->assertOk()->assertDontSee('Rice seed release on Friday');

        // Only the publishing office can withdraw it; afterwards farmers no longer see it.
        $this->actingAs(User::findOrFail(3))->delete(route('lgu-announcements.destroy', $announcement))->assertNotFound();
        $this->actingAs($staff)->delete(route('lgu-announcements.destroy', $announcement))->assertRedirect();
        $this->assertNotNull($announcement->fresh()->withdrawn_at);
        $this->portalLogin('AGRI-F-000001');
        $this->get(route('farmer-portal.announcements'))->assertOk()->assertDontSee('Rice seed release on Friday');

        // Expiry hides an announcement after its show-until day.
        $this->actingAs($staff)->post(route('lgu-announcements.store'), ['title' => 'Short notice', 'body' => 'Only this week.', 'expires_on' => '2026-12-08'])->assertRedirect();
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(9, 0));
        $this->portalLogin('AGRI-F-000001');
        $this->get(route('farmer-portal.announcements'))->assertOk()->assertDontSee('Short notice');

        // Validation and role limits.
        $this->actingAs($staff)->post(route('lgu-announcements.store'), ['title' => '', 'body' => 'x'])->assertSessionHasErrors('title');
        $this->actingAs($staff)->post(route('lgu-announcements.store'), ['title' => 'Past', 'body' => 'x', 'expires_on' => '2026-01-01'])->assertSessionHasErrors('expires_on');
        $this->actingAs(User::findOrFail(4))->post(route('lgu-announcements.store'), ['title' => 'Province', 'body' => 'x']);
        $this->assertSame(0, LguAnnouncement::query()->where('title', 'Province')->count());
        $this->assertStringNotContainsString('Bring your farmer ID.', DB::table('audit_logs')->get()->toJson());
    }

    public function test_the_mobile_api_uses_the_same_scoped_thread_counts_and_announcements(): void
    {
        $token = $this->mobileToken('AGRI-F-000001');
        $this->getJson('/api/farmer-mobile/notifications', $this->bearer($token))->assertOk()->assertJsonPath('messages', 0)->assertJsonPath('announcements', 0);
        $sent = $this->postJson('/api/farmer-mobile/messages', ['body' => 'Tanong po tungkol sa abono'], $this->bearer($token))->assertCreated()
            ->assertJsonPath('message.mine', true)->assertJsonPath('message.author', 'You');
        $this->postJson('/api/farmer-mobile/messages', ['body' => ' '], $this->bearer($token))->assertUnprocessable();

        $conversation = FarmerConversation::sole();
        app(FarmerMessaging::class)->sendFromStaff(User::findOrFail(1), $conversation, 'Mayroon po sa opisina.');
        app(FarmerMessaging::class)->publish(User::findOrFail(1), ['title' => 'Office closed Monday', 'body' => 'Holiday.']);
        $this->getJson('/api/farmer-mobile/notifications', $this->bearer($token))->assertJsonPath('messages', 1)->assertJsonPath('announcements', 1);

        $thread = $this->getJson('/api/farmer-mobile/messages', $this->bearer($token))->assertOk()
            ->assertJsonPath('office', 'Town A agriculture office')->assertJsonPath('data.1.author', 'Town A agriculture office')
            ->assertJsonPath('data.1.mine', false)->assertJsonPath('unread', 1);
        $this->assertStringNotContainsString('Office Staff One', $thread->getContent());
        $this->postJson('/api/farmer-mobile/messages/read', ['up_to' => $thread->json('data.1.id')], $this->bearer($token))->assertNoContent();
        $announcements = $this->getJson('/api/farmer-mobile/announcements', $this->bearer($token))->assertOk()->assertJsonPath('data.0.title', 'Office closed Monday');
        $this->postJson('/api/farmer-mobile/announcements/read', ['up_to' => $announcements->json('data.0.id')], $this->bearer($token))->assertNoContent();
        $this->getJson('/api/farmer-mobile/notifications', $this->bearer($token))->assertJsonPath('messages', 0)->assertJsonPath('announcements', 0);
        $this->assertSame($sent->json('message.id'), $thread->json('data.0.id'));

        // Another municipality's farmer gets their own empty thread and none of Town A's notices.
        $other = $this->mobileToken('AGRI-F-000003');
        $this->getJson('/api/farmer-mobile/messages', $this->bearer($other))->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('office', 'Town B agriculture office');
        $this->getJson('/api/farmer-mobile/announcements', $this->bearer($other))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/farmer-mobile/messages')->assertUnauthorized();
    }

    public function test_sending_is_rate_limited_per_farmer(): void
    {
        $token = $this->mobileToken('AGRI-F-000001');
        foreach (range(1, 10) as $attempt) {
            $this->postJson('/api/farmer-mobile/messages', ['body' => 'Message '.$attempt], $this->bearer($token))->assertCreated();
        }
        $this->postJson('/api/farmer-mobile/messages', ['body' => 'One too many'], $this->bearer($token))->assertStatus(429);
        $this->assertSame(10, FarmerMessage::count());
    }

    public function test_read_markers_only_move_forward_and_never_past_the_newest_message(): void
    {
        $conversation = $this->conversationWithFarmerMessage();
        $messaging = app(FarmerMessaging::class);
        $staff = User::findOrFail(1);
        $first = (int) $conversation->last_message_id;
        $second = $messaging->sendFromFarmer(FarmerPortalAccount::findOrFail(1), 'A second question')->id;
        $messaging->markReadByStaff($staff, $conversation->fresh(), $second);
        $messaging->markReadByStaff($staff, $conversation->fresh(), $first);
        $this->assertSame($second, (int) $conversation->fresh()->staff_read_message_id);
        $messaging->markReadByStaff($staff, $conversation->fresh(), 999999);
        $this->assertSame($second, (int) $conversation->fresh()->staff_read_message_id);
    }

    public function test_a_transferred_farmers_old_thread_is_readable_but_closed_to_new_messages(): void
    {
        $conversation = $this->conversationWithFarmerMessage();
        DB::table('farmers')->where('id', 1)->update(['municipality_id' => 2]);
        DB::table('farmer_portal_accounts')->where('farmer_id', 1)->update(['municipality_id' => 2]);

        $this->actingAs(User::findOrFail(1))->get(route('farmer-messages.show', $conversation))->assertOk()
            ->assertSee('Need help with my parcel')->assertSee('registered with another municipality')->assertDontSee('data-message-input', false);
        $this->post(route('farmer-messages.reply', $conversation), ['body' => 'Would never arrive'])->assertForbidden();
        $this->assertSame(0, FarmerMessage::query()->where('body', 'Would never arrive')->count());
    }

    public function test_a_failed_save_keeps_the_message_out_of_the_log(): void
    {
        $conversation = $this->conversationWithFarmerMessage();
        DB::statement("CREATE TRIGGER refuse_messages BEFORE INSERT ON farmer_messages BEGIN SELECT RAISE(ABORT, 'synthetic failure'); END");
        $logged = [];
        Log::listen(function ($entry) use (&$logged): void {
            $logged[] = $entry->message.' '.json_encode($entry->context).' '.(string) ($entry->context['exception'] ?? '');
        });

        $this->actingAs(User::findOrFail(1))->postJson(route('farmer-messages.reply', $conversation), ['body' => 'Very private words'])
            ->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->assertCount(1, $logged);
        $this->assertStringContainsString('could not be saved', $logged[0]);
        $this->assertStringNotContainsString('Very private words', implode(' ', $logged));
    }

    public function test_mobile_farmers_behind_one_address_have_separate_allowances(): void
    {
        [$first, $second] = [$this->mobileToken('AGRI-F-000001'), $this->mobileToken('AGRI-F-000003')];
        foreach (range(1, 60) as $attempt) {
            $this->getJson('/api/farmer-mobile/profile', $this->bearer($first))->assertOk();
        }
        $this->getJson('/api/farmer-mobile/profile', $this->bearer($first))->assertStatus(429);
        $this->getJson('/api/farmer-mobile/profile', $this->bearer($second))->assertOk();
    }

    public function test_the_feature_stays_hidden_until_its_migration_is_applied(): void
    {
        Schema::drop('lgu_announcements');
        Schema::drop('farmer_messages');
        Schema::drop('farmer_conversations');
        Once::flush();
        $this->assertFalse(FarmerMessaging::installed());

        $this->portalLogin('AGRI-F-000001');
        $this->get(route('farmer-portal.home'))->assertOk()->assertDontSee(route('farmer-portal.messages'));
        $this->get(route('farmer-portal.messages'))->assertNotFound();
        $this->actingAs(User::findOrFail(1))->get(route('farmers.records', 1))->assertOk()->assertDontSee('Farmer messages')->assertDontSee('Message farmer');
        $this->get(route('farmer-messages.index'))->assertNotFound();
        // A typed record address must not query the missing table.
        $this->get('/farmer-messages/5')->assertNotFound();
        $this->getJson('/api/farmer-mobile/notifications', $this->bearer($this->mobileToken('AGRI-F-000001')))->assertNotFound();
    }

    private function conversationWithFarmerMessage(): FarmerConversation
    {
        app(FarmerMessaging::class)->sendFromFarmer(FarmerPortalAccount::findOrFail(1), 'Need help with my parcel');

        return FarmerConversation::sole();
    }

    private function portalLogin(string $loginId)
    {
        auth()->guard('farmer')->logout();
        $this->flushSession();

        return $this->post(route('farmer-portal.login.attempt'), ['login_id' => $loginId, 'password' => $this->password]);
    }

    private function mobileToken(string $loginId): string
    {
        return (string) $this->postJson('/api/farmer-mobile/login', ['login_id' => $loginId, 'password' => $this->password])->assertOk()->json('token');
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    private function fixtures(): void
    {
        DB::table('provinces')->insert(['id' => 1, 'name' => 'Sample province', 'is_active' => true]);
        DB::table('municipalities')->insert(['id' => 1, 'name' => 'Town A', 'province_id' => 1, 'is_active' => true]);
        DB::table('municipalities')->insert(['id' => 2, 'name' => 'Town B', 'province_id' => 1, 'is_active' => true]);
        foreach ([[1, 1, 'Juana', 'Dela Cruz', 'AGRI-F-000001'], [2, 1, 'Pedro', 'Reyes', 'AGRI-F-000002'], [3, 2, 'Other', 'Townsfolk', 'AGRI-F-000003']] as [$id, $municipality, $first, $last, $agri]) {
            DB::table('farmers')->insert(['id' => $id, 'municipality_id' => $municipality, 'first_name' => $first, 'last_name' => $last]);
        }
        foreach ([1 => 1, 3 => 2] as $farmer => $municipality) {
            FarmerPortalAccount::create(['farmer_id' => $farmer, 'municipality_id' => $municipality, 'login_id' => sprintf('AGRI-F-%06d', $farmer),
                'password' => Hash::make($this->password), 'activated_at' => now(), 'is_active' => true, 'session_version' => 1]);
        }
        $users = [
            [1, 'Office Staff One', User::ROLE_MUNICIPAL_STAFF, 1, 1], [2, 'Town Head', User::ROLE_MUNICIPAL_HEAD, 1, 1],
            [3, 'Other Town Staff', User::ROLE_MUNICIPAL_STAFF, 2, 1], [4, 'Province Staff', User::ROLE_PROVINCIAL_STAFF, null, 1],
            [5, 'Super Admin', User::ROLE_SUPER_ADMIN, null, 1], [6, 'Owner', User::ROLE_SYSTEM_OWNER, null, null],
            [7, 'Veterinary', User::ROLE_PROVINCIAL_VET, null, 1], [8, 'Evaluator', User::ROLE_GIS_EVALUATOR, null, null],
        ];
        foreach ($users as [$id, $name, $role, $municipality, $province]) {
            DB::table('users')->insert(['id' => $id, 'name' => $name, 'email' => 'user'.$id.'@example.test', 'password' => Hash::make('unused-'.$id),
                'role' => $role, 'municipality_id' => $municipality, 'province_id' => $province, 'is_active' => true]);
        }
    }
}
