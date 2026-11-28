<?php

namespace App\Policies;

use App\Models\Family;
use App\Models\User;

class FamilyPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Family $family): bool
    {
        return $user->canAccessFamily($family);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Family $family): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        return $user->families()
            ->where('families.id', $family->id)
            ->wherePivotIn('role', ['owner', 'admin', 'family_admin', 'event_organizer'])
            ->exists();
    }

    public function delete(User $user, Family $family): bool
    {
        if ($user->is_super_admin) {
            return true;
        }

        return $user->families()
            ->where('families.id', $family->id)
            ->wherePivot('role', 'owner')
            ->exists();
    }
}
