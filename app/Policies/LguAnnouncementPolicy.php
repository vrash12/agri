<?php

namespace App\Policies;

use App\Models\LguAnnouncement;
use App\Models\User;

/** Announcements follow the same office boundary as farmer messages. */
class LguAnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return FarmerConversationPolicy::handles($user, $user->municipality_id ? (int) $user->municipality_id : null);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, LguAnnouncement $announcement): bool
    {
        return FarmerConversationPolicy::handles($user, (int) $announcement->municipality_id);
    }
}
