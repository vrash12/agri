<?php

namespace App\Modules\Messaging\Application;

use App\Models\Farmer;
use App\Models\FarmerConversation;
use App\Models\FarmerMessage;
use App\Models\FarmerPortalAccount;
use App\Models\LguAnnouncement;
use App\Models\User;
use App\Modules\Farmers\Application\FarmerIdentifier;
use App\Support\AuditTrail;
use App\Support\LocalTime;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Farmer ↔ LGU agriculture office messages and announcements.
 *
 * A farmer reaches only the conversation with the LGU of their own, currently usable portal
 * account; staff reach only conversations whose numeric municipality_id is their assigned
 * municipality (FarmerConversationPolicy). Every operation rechecks that party. Message
 * bodies are private: they never enter audit records, logs, caches or AI providers.
 */
final class FarmerMessaging
{
    public const MAX_BODY = 2000;

    public const MAX_TITLE = 120;

    public const THREAD_PAGE = 30;

    public const UPDATE_LIMIT = 50;

    /** The feature stays hidden until its additive migration has been applied. */
    public static function installed(): bool
    {
        return once(fn (): bool => Schema::hasTable('farmer_conversations') && Schema::hasTable('farmer_messages') && Schema::hasTable('lgu_announcements'));
    }

    /** Normalizes line endings and removes control characters other than newlines and tabs. */
    public static function cleanBody(mixed $body, string $field = 'body', int $maximum = self::MAX_BODY): string
    {
        if (! is_string($body)) {
            throw ValidationException::withMessages([$field => 'Write a message before sending.']);
        }
        $body = preg_replace('/[^\P{Cc}\n\t]/u', '', str_replace(["\r\n", "\r"], "\n", $body));
        if ($body === null) {
            throw ValidationException::withMessages([$field => 'The text contains characters that cannot be saved.']);
        }
        $body = trim((string) preg_replace("/\n{3,}/", "\n\n", $body));
        if ($body === '') {
            throw ValidationException::withMessages([$field => $field === 'body' ? 'Write a message before sending.' : 'This field is required.']);
        }
        if (mb_strlen($body) > $maximum) {
            throw ValidationException::withMessages([$field => 'Keep this to '.number_format($maximum).' characters or fewer.']);
        }

        return $body;
    }

    // Farmer side -------------------------------------------------------------------------

    /** The account's conversation with its own LGU office, created on first use. */
    public function conversationForFarmer(FarmerPortalAccount $account): FarmerConversation
    {
        Gate::forUser($account)->authorize('view', $account);
        abort_unless($account->hasUsableScope(), 403);

        return FarmerConversation::query()->createOrFirst([
            'farmer_id' => (int) $account->farmer_id, 'municipality_id' => (int) $account->municipality_id,
        ]);
    }

    /** @return array{conversation: FarmerConversation, messages: Collection<int, FarmerMessage>, older: int|null} */
    public function farmerThread(FarmerPortalAccount $account, ?int $before = null): array
    {
        $conversation = $this->conversationForFarmer($account);

        return ['conversation' => $conversation] + $this->page($conversation, $before);
    }

    public function sendFromFarmer(FarmerPortalAccount $account, mixed $body): FarmerMessage
    {
        $body = self::cleanBody($body);
        $conversation = $this->conversationForFarmer($account);
        $message = $this->append($conversation, FarmerConversation::SENDER_FARMER, null, $body);
        AuditTrail::record('farmer_message_sent', 'Farmer messages', 'A farmer sent a message to the agriculture office.', [
            'actor' => $account, 'actor_role' => 'farmer', 'actor_name' => 'Farmer portal account',
            'auditable' => $conversation, 'municipality_id' => $conversation->municipality_id,
            'metadata' => ['characters' => mb_strlen($body)],
        ]);

        return $message;
    }

    /** Marks the farmer side read up to a message the farmer was actually shown. */
    public function markReadByFarmer(FarmerPortalAccount $account, int $upTo): void
    {
        $conversation = $this->conversationForFarmer($account);
        $this->advance($conversation, 'farmer_read_message_id', min($upTo, (int) $conversation->last_message_id));
    }

    /** @return array{messages: int, announcements: int} */
    public function farmerUnread(FarmerPortalAccount $account): array
    {
        if (! self::installed()) {
            return ['messages' => 0, 'announcements' => 0];
        }
        $conversation = FarmerConversation::query()->where('farmer_id', (int) $account->farmer_id)
            ->where('municipality_id', (int) $account->municipality_id)->first(['id', 'farmer_read_message_id', 'announcements_read_id']);
        $messages = $conversation === null ? 0 : FarmerMessage::query()->where('farmer_conversation_id', $conversation->id)
            ->where('sender', FarmerConversation::SENDER_STAFF)->where('id', '>', (int) $conversation->farmer_read_message_id)->count();
        $announcements = LguAnnouncement::query()->visible()->where('municipality_id', (int) $account->municipality_id)
            ->where('id', '>', (int) ($conversation?->announcements_read_id ?? 0))->count();

        return ['messages' => $messages, 'announcements' => $announcements];
    }

    public function farmerAnnouncements(FarmerPortalAccount $account, int $page): Paginator
    {
        Gate::forUser($account)->authorize('view', $account);
        abort_unless($account->hasUsableScope(), 403);

        return LguAnnouncement::query()->visible()->where('municipality_id', (int) $account->municipality_id)
            ->orderByDesc('published_at')->orderByDesc('id')
            ->simplePaginate(10, ['id', 'title', 'body', 'published_at', 'expires_at'], 'page', $page);
    }

    public function markAnnouncementsRead(FarmerPortalAccount $account, int $upTo): void
    {
        $conversation = $this->conversationForFarmer($account);
        $latest = (int) LguAnnouncement::query()->visible()->where('municipality_id', (int) $account->municipality_id)->max('id');
        $this->advance($conversation, 'announcements_read_id', min($upTo, $latest));
    }

    // Office side -------------------------------------------------------------------------

    public function inbox(User $user, ?string $search, bool $unreadOnly, int $page): LengthAwarePaginator
    {
        Gate::forUser($user)->authorize('viewAny', FarmerConversation::class);
        $query = FarmerConversation::query()->where('municipality_id', (int) $user->municipality_id)->whereNotNull('last_message_id')
            ->with('farmer:id,municipality_id,first_name,middle_name,last_name,ext_name');
        if ($unreadOnly) {
            $this->unreadForStaff($query);
        }
        if ($search !== null && trim($search) !== '') {
            // A complete AgriLGU ID is derived from the farmer key; anything else matches names.
            $farmerId = FarmerIdentifier::parse($search);
            if ($farmerId !== null) {
                $query->where('farmer_id', $farmerId);
            } else {
                $like = '%'.addcslashes(trim($search), '%_\\').'%';
                $query->whereHas('farmer', fn (Builder $farmer) => $farmer->where(fn (Builder $match) => $match
                    ->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)));
            }
        }

        // Unread threads first, then the most recent conversation.
        return $query->orderByRaw("CASE WHEN last_sender = 'farmer' AND last_message_id > staff_read_message_id THEN 0 ELSE 1 END")
            ->orderByDesc('last_message_at')->orderByDesc('id')
            ->paginate(20, ['*'], 'page', $page)->withQueryString();
    }

    /** Conversations whose newest message is an unread farmer message; 0 for anyone outside the office. */
    public function staffUnreadCount(User $user): int
    {
        if (! self::installed() || ! Gate::forUser($user)->allows('viewAny', FarmerConversation::class)) {
            return 0;
        }

        return $this->unreadForStaff(FarmerConversation::query()->where('municipality_id', (int) $user->municipality_id))->count();
    }

    /** Opens (or reopens) the thread with one farmer of the user's own municipality. */
    public function conversationWith(User $user, Farmer $farmer): FarmerConversation
    {
        Gate::forUser($user)->authorize('start', [FarmerConversation::class, $farmer]);

        return FarmerConversation::query()->createOrFirst(['farmer_id' => (int) $farmer->id, 'municipality_id' => (int) $farmer->municipality_id]);
    }

    /** @return array{messages: Collection<int, FarmerMessage>, older: int|null} */
    public function staffThread(User $user, FarmerConversation $conversation, ?int $before = null): array
    {
        Gate::forUser($user)->authorize('view', $conversation);

        return $this->page($conversation, $before);
    }

    public function sendFromStaff(User $user, FarmerConversation $conversation, mixed $body): FarmerMessage
    {
        Gate::forUser($user)->authorize('reply', $conversation);
        $body = self::cleanBody($body);
        $message = $this->append($conversation, FarmerConversation::SENDER_STAFF, $user, $body);
        AuditTrail::record('farmer_message_replied', 'Farmer messages', 'Agriculture office staff sent a message to a farmer.', [
            'actor' => $user, 'auditable' => $conversation, 'municipality_id' => $conversation->municipality_id,
            'metadata' => ['characters' => mb_strlen($body)],
        ]);

        return $message;
    }

    public function markReadByStaff(User $user, FarmerConversation $conversation, int $upTo): void
    {
        Gate::forUser($user)->authorize('view', $conversation);
        $this->advance($conversation, 'staff_read_message_id', min($upTo, (int) $conversation->last_message_id));
    }

    public function officeAnnouncements(User $user, int $page): LengthAwarePaginator
    {
        Gate::forUser($user)->authorize('viewAny', LguAnnouncement::class);

        return LguAnnouncement::query()->where('municipality_id', (int) $user->municipality_id)->with('author:id,name')
            ->orderByDesc('published_at')->orderByDesc('id')->paginate(15, ['*'], 'page', $page)->withQueryString();
    }

    /** @param array{title?: mixed, body?: mixed, expires_on?: string|null} $data */
    public function publish(User $user, array $data): LguAnnouncement
    {
        Gate::forUser($user)->authorize('create', LguAnnouncement::class);
        $title = trim((string) preg_replace('/\s+/u', ' ', self::cleanBody($data['title'] ?? null, 'title', self::MAX_TITLE)));
        $body = self::cleanBody($data['body'] ?? null);
        $expires = empty($data['expires_on']) ? null : Carbon::parse((string) $data['expires_on'], LocalTime::timezone())->endOfDay()->utc();
        $announcement = new LguAnnouncement(['title' => $title, 'body' => $body]);
        $announcement->forceFill([
            'municipality_id' => (int) $user->municipality_id, 'author_user_id' => $user->id,
            'published_at' => now(), 'expires_at' => $expires,
        ]);
        $this->withoutLoggingText(fn () => $announcement->save(), 'lgu_announcement', (int) $user->municipality_id);
        AuditTrail::record('lgu_announcement_published', 'Farmer messages', 'Agriculture office staff published an announcement to registered farmers.', [
            'actor' => $user, 'auditable' => $announcement, 'municipality_id' => $announcement->municipality_id,
            'metadata' => ['title_characters' => mb_strlen($title), 'body_characters' => mb_strlen($body), 'expires_on' => $data['expires_on'] ?? null],
        ]);

        return $announcement;
    }

    public function withdraw(User $user, LguAnnouncement $announcement): void
    {
        Gate::forUser($user)->authorize('delete', $announcement);
        if ($announcement->withdrawn_at !== null) {
            return;
        }
        $announcement->forceFill(['withdrawn_at' => now()])->save();
        AuditTrail::record('lgu_announcement_withdrawn', 'Farmer messages', 'Agriculture office staff withdrew an announcement.', [
            'actor' => $user, 'auditable' => $announcement, 'municipality_id' => $announcement->municipality_id,
        ]);
    }

    // Shared ------------------------------------------------------------------------------

    /** @return Collection<int, FarmerMessage> Messages newer than $after, oldest first. */
    public function messagesAfter(FarmerConversation $conversation, int $after): Collection
    {
        return $conversation->messages()->with('author:id,name')->where('id', '>', $after)
            ->orderBy('id')->limit(self::UPDATE_LIMIT)->get(['id', 'farmer_conversation_id', 'sender', 'sender_user_id', 'body', 'created_at']);
    }

    /**
     * Presentation fields only. Farmers see the office name, never individual staff names.
     *
     * @return array{id: int, from: string, mine: bool, author: string, body: string, sent_at: string|null, sent_label: string}
     */
    public function present(FarmerMessage $message, string $viewer, string $farmerName, string $officeName): array
    {
        $fromFarmer = $message->fromFarmer();
        $author = match (true) {
            $fromFarmer && $viewer === 'farmer' => 'You',
            $fromFarmer => $farmerName,
            $viewer === 'farmer' => $officeName,
            default => ($message->author?->name ?: 'Office staff').' · '.$officeName,
        };

        return [
            'id' => (int) $message->id, 'from' => $fromFarmer ? 'farmer' : 'office',
            'mine' => $fromFarmer === ($viewer === 'farmer'), 'author' => $author, 'body' => (string) $message->body,
            'sent_at' => $message->created_at?->toIso8601String(), 'sent_label' => self::when($message->created_at),
        ];
    }

    public static function when(mixed $moment): string
    {
        $local = LocalTime::fromUtc($moment);
        if ($local === null) {
            return '';
        }

        return $local->isSameDay(LocalTime::now()) ? 'Today, '.$local->format('g:i A') : $local->format('M j, Y · g:i A');
    }

    public static function farmerName(?Farmer $farmer): string
    {
        $name = trim(implode(' ', array_filter([$farmer?->first_name, $farmer?->middle_name, $farmer?->last_name, $farmer?->ext_name])));

        return $name !== '' ? $name : 'Farmer';
    }

    public static function officeName(FarmerConversation $conversation): string
    {
        $municipality = $conversation->relationLoaded('municipality') ? $conversation->municipality : $conversation->municipality()->first(['id', 'name']);

        return trim(($municipality?->name ?? 'Your LGU').' agriculture office');
    }

    /** @return array{messages: Collection<int, FarmerMessage>, older: int|null} */
    private function page(FarmerConversation $conversation, ?int $before): array
    {
        $rows = $conversation->messages()->with('author:id,name')
            ->when($before !== null && $before > 0, fn ($query) => $query->where('id', '<', $before))
            ->orderByDesc('id')->limit(self::THREAD_PAGE + 1)
            ->get(['id', 'farmer_conversation_id', 'sender', 'sender_user_id', 'body', 'created_at']);
        $more = $rows->count() > self::THREAD_PAGE;
        $rows = $rows->take(self::THREAD_PAGE)->reverse()->values();

        return ['messages' => $rows, 'older' => $more && $rows->isNotEmpty() ? (int) $rows->first()->id : null];
    }

    private function append(FarmerConversation $conversation, string $sender, ?User $author, string $body): FarmerMessage
    {
        return $this->withoutLoggingText(fn (): FarmerMessage => DB::transaction(function () use ($conversation, $sender, $author, $body): FarmerMessage {
            // Serializes writers of this conversation so last-message fields always match the newest row.
            $locked = FarmerConversation::query()->whereKey($conversation->id)->lockForUpdate()->firstOrFail();
            $message = new FarmerMessage(['body' => $body]);
            $message->forceFill(['farmer_conversation_id' => $locked->id, 'sender' => $sender, 'sender_user_id' => $author?->id])->save();
            $locked->forceFill([
                'last_message_id' => $message->id, 'last_sender' => $sender, 'last_message_at' => $message->created_at,
                'last_message_preview' => Str::limit((string) preg_replace('/\s+/u', ' ', $body), 120, '…'),
                // Writing in the thread means the writer has seen it up to this message.
                $sender === FarmerConversation::SENDER_FARMER ? 'farmer_read_message_id' : 'staff_read_message_id' => $message->id,
            ])->save();
            $conversation->setRawAttributes($locked->getAttributes(), true);

            return $message;
        }), 'farmer_message', (int) $conversation->municipality_id);
    }

    /**
     * A QueryException carries the bound values, so an unhandled one would write private text
     * to the log. Only the kind, office and SQL state are kept; the sender is asked to retry.
     *
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    private function withoutLoggingText(callable $write, string $kind, int $municipalityId): mixed
    {
        try {
            return $write();
        } catch (QueryException $exception) {
            Log::error('Farmer messaging text could not be saved.', [
                'kind' => $kind, 'municipality_id' => $municipalityId, 'sql_state' => (string) $exception->getCode(),
            ]);
        }

        throw ValidationException::withMessages(['body' => 'This could not be saved right now. Your text is still here. Please try again.']);
    }

    /** Read markers only move forward, so a late or replayed request cannot mark fewer messages read. */
    private function advance(FarmerConversation $conversation, string $column, int $upTo): void
    {
        if ($upTo <= 0) {
            return;
        }
        $updated = FarmerConversation::query()->whereKey($conversation->id)->where($column, '<', $upTo)->update([$column => $upTo]);
        if ($updated > 0) {
            $conversation->setAttribute($column, $upTo);
        }
    }

    private function unreadForStaff(Builder $query): Builder
    {
        return $query->where('last_sender', FarmerConversation::SENDER_FARMER)->whereColumn('last_message_id', '>', 'staff_read_message_id');
    }
}
