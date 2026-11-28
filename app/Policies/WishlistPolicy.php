<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wishlist;
use App\Services\WishlistService;

class WishlistPolicy
{
    public function __construct(
        protected WishlistService $wishlistService,
    ) {}

    /**
     * A wishlist can ONLY be viewed by its owner OR by the Secret Santa assigned to gift that member.
     * Administrators cannot casually browse everyone's wishlist if doing so would compromise privacy,
     * unless viewing as the member or their Secret Santa.
     */
    public function view(?User $user, Wishlist $wishlist, ?int $viewerMemberId = null): bool
    {
        if ($viewerMemberId === null) {
            return false;
        }

        return $this->wishlistService->canMemberViewWishlist(
            $wishlist->event,
            $viewerMemberId,
            (int) $wishlist->family_member_id
        );
    }

    /**
     * Only the owner of the wishlist can add, edit, or remove items from their wishlist.
     */
    public function update(?User $user, Wishlist $wishlist, ?int $viewerMemberId = null): bool
    {
        return $viewerMemberId !== null && (int) $wishlist->family_member_id === $viewerMemberId;
    }
}
