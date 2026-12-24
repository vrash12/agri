<?php

namespace App\Policies;

use App\Models\Farmer;
use App\Models\FarmerConversation;
use App\Models\User;

/**
 * Owner decision (December 7, 2026): only the farmer's own municipal agriculture office
 * (Municipal Staff and Municipal Head assigned to that municipality) reads and answers
 * farmer messages. Provincial, regional, owner, veterinary, evaluator and visitor
 * accounts are denied, including read-only access.
 */
class FarmerConversationPolicy
{
    public static function handles(User $user, ?int $municipalityId): bool
    {
        return $municipalityId !== null && $municipalityId > 0
            && $user->isActive() && ! $user->isVisitor()
            && $user->hasAnyRole([User::ROLE_MUNICIPAL_HEAD, User::ROLE_MUNICIPAL_STAFF])
            && (int) $user->municipality_id === $municipalityId
            && $user->hasUsableScope();
    }

    public function viewAny(User $user): bool
    {
        return self::handles($user, $user->municipality_id ? (int) $user->municipality_id : null);
    }

    public function view(User $user, FarmerConversation $conversation): bool
    {
        return self::handles($user, (int) $conversation->municipality_id);
    }

    public function reply(User $user, FarmerConversation $conversation): bool
    {
        // After a transfer the farmer only sees the thread with their new office.
        return $this->view($user, $conversation)
            && $conversation->farmer()->where('municipality_id', (int) $conversation->municipality_id)->exists();
    }

    /** Opening (or reopening) the thread with one farmer of the office's municipality. */
    public function start(User $user, Farmer $farmer): bool
    {
        return self::handles($user, (int) $farmer->municipality_id);
    }
}
