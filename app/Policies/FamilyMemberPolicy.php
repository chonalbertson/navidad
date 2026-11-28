<?php

namespace App\Policies;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;

class FamilyMemberPolicy
{
    public function viewAny(User $user, ?Family $family = null): bool
    {
        return $family === null || $user->canAccessFamily($family);
    }

    public function view(User $user, FamilyMember $member): bool
    {
        return $user->canAccessFamily($member->family_id);
    }

    public function create(User $user, ?Family $family = null): bool
    {
        if ($family === null) {
            return $user->current_family_id !== null || $user->is_super_admin;
        }

        return $user->canAccessFamily($family);
    }

    public function update(User $user, FamilyMember $member): bool
    {
        return $user->canAccessFamily($member->family_id);
    }

    public function delete(User $user, FamilyMember $member): bool
    {
        return $user->canAccessFamily($member->family_id);
    }
}
