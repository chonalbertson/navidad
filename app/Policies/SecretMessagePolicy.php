<?php

namespace App\Policies;

use App\Models\SecretMessage;
use App\Models\User;

class SecretMessagePolicy
{
    /**
     * Only the sender or the recipient of the secret message can view it in their portal thread.
     */
    public function view(?User $user, SecretMessage $message, ?int $viewerMemberId = null): bool
    {
        if ($viewerMemberId === null) {
            return false;
        }

        return (int) $message->sender_member_id === $viewerMemberId
            || (int) $message->recipient_member_id === $viewerMemberId;
    }

    /**
     * Family administrators can moderate flagged messages without exposing Secret Santa identities.
     */
    public function moderate(User $user, SecretMessage $message): bool
    {
        return $user->canAccessFamily($message->family_id);
    }
}
