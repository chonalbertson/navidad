<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\Family;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user, ?Family $family = null): bool
    {
        return $family === null || $user->canAccessFamily($family);
    }

    public function view(User $user, Event $event): bool
    {
        return $user->canAccessFamily($event->family_id);
    }

    public function create(User $user, ?Family $family = null): bool
    {
        if ($family === null) {
            return $user->current_family_id !== null || $user->is_super_admin;
        }

        return $user->canAccessFamily($family);
    }

    public function update(User $user, Event $event): bool
    {
        return $user->canAccessFamily($event->family_id);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->canAccessFamily($event->family_id) && ! $event->is_locked;
    }

    public function executeDraw(User $user, Event $event): bool
    {
        return $user->canAccessFamily($event->family_id) && ! $event->is_locked;
    }

    public function manageRestrictions(User $user, Event $event): bool
    {
        return $user->canAccessFamily($event->family_id);
    }
}
