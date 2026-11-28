<?php

namespace App\Policies;

use App\Models\Draw;
use App\Models\DrawAssignment;
use App\Models\Event;
use App\Models\User;

class DrawPolicy
{
    /**
     * Administrators can view draw metadata (version, timestamp, participation counts, verification hash),
     * NEVER individual secret assignments.
     */
    public function viewMetadata(User $user, Draw $draw): bool
    {
        return $user->canAccessFamily($draw->family_id);
    }

    /**
     * Administrators can execute a new draw if they belong to the family and no active completed draw exists.
     */
    public function execute(User $user, Event $event): bool
    {
        return $user->canAccessFamily($event->family_id) && ! $event->is_locked;
    }

    /**
     * Administrators can annul a draw via the controlled administrative procedure.
     */
    public function annul(User $user, Draw $draw): bool
    {
        return $user->canAccessFamily($draw->family_id) && $draw->status === 'completed';
    }

    /**
     * Nobody (not even administrators or super-admins) can inspect full secret assignments from the admin panel;
     * only the authenticated participant who owns the giver_participant_id can reveal their own assignment.
     */
    public function viewAssignment(?User $user, DrawAssignment $assignment, ?int $authenticatedParticipantId = null): bool
    {
        if ($authenticatedParticipantId !== null) {
            return (int) $assignment->giver_participant_id === $authenticatedParticipantId;
        }

        return false;
    }
}
