<?php

namespace App\Services;

use App\Models\DrawAssignment;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class WishlistService
{
    public const PRIORITY_HIGH = 'high';

    public const PRIORITY_MEDIUM = 'medium';

    public const PRIORITY_LOW = 'low';

    public function __construct(
        protected AuditService $auditService,
    ) {}

    /**
     * Retrieve or initialize the wishlist for an event participant.
     */
    public function getOrCreateWishlist(EventParticipant $participant): Wishlist
    {
        $memberName = $participant->member?->first_name ?? 'Participante';

        return Wishlist::firstOrCreate(
            [
                'family_id' => $participant->family_id,
                'event_id' => $participant->event_id,
                'event_participant_id' => $participant->id,
                'family_member_id' => $participant->family_member_id,
            ],
            [
                'title' => "Lista de deseos de {$memberName}",
            ]
        );
    }

    /**
     * Add an item to a participant's wishlist.
     *
     * @param  array<string, mixed>  $data
     */
    public function addItem(EventParticipant $participant, array $data): WishlistItem
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('El nombre del deseo o regalo es obligatorio.');
        }

        $priority = (string) ($data['priority'] ?? self::PRIORITY_MEDIUM);
        if (! in_array($priority, [self::PRIORITY_HIGH, self::PRIORITY_MEDIUM, self::PRIORITY_LOW], true)) {
            $priority = self::PRIORITY_MEDIUM;
        }

        return DB::transaction(function () use ($participant, $data, $name, $priority): WishlistItem {
            $wishlist = $this->getOrCreateWishlist($participant);

            $nextOrder = ((int) WishlistItem::query()
                ->where('wishlist_id', $wishlist->id)
                ->max('sort_order')) + 1;

            $item = WishlistItem::create([
                'wishlist_id' => $wishlist->id,
                'family_id' => $participant->family_id,
                'name' => $name,
                'description' => $data['description'] ?? null,
                'image_path' => $data['image_path'] ?? null,
                'reference_url' => $data['reference_url'] ?? null,
                'priority' => $priority,
                'estimated_price' => isset($data['estimated_price']) && $data['estimated_price'] !== ''
                    ? (float) $data['estimated_price']
                    : null,
                'comments' => $data['comments'] ?? null,
                'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : $nextOrder,
            ]);

            $this->auditService->log(
                action: 'wishlist_item.added',
                auditable: $item,
                newValues: $item->toArray(),
                familyId: $participant->family_id,
                familyMemberId: $participant->family_member_id,
            );

            return $item;
        });
    }

    /**
     * Update an existing wishlist item.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateItem(WishlistItem $item, array $data): WishlistItem
    {
        $oldValues = $item->toArray();

        $priority = (string) ($data['priority'] ?? $item->priority);
        if (! in_array($priority, [self::PRIORITY_HIGH, self::PRIORITY_MEDIUM, self::PRIORITY_LOW], true)) {
            $priority = $item->priority;
        }

        $item->update([
            'name' => isset($data['name']) ? trim((string) $data['name']) : $item->name,
            'description' => array_key_exists('description', $data) ? $data['description'] : $item->description,
            'image_path' => array_key_exists('image_path', $data) ? $data['image_path'] : $item->image_path,
            'reference_url' => array_key_exists('reference_url', $data) ? $data['reference_url'] : $item->reference_url,
            'priority' => $priority,
            'estimated_price' => array_key_exists('estimated_price', $data)
                ? ($data['estimated_price'] !== null && $data['estimated_price'] !== '' ? (float) $data['estimated_price'] : null)
                : $item->estimated_price,
            'comments' => array_key_exists('comments', $data) ? $data['comments'] : $item->comments,
            'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : $item->sort_order,
        ]);

        $this->auditService->log(
            action: 'wishlist_item.updated',
            auditable: $item,
            oldValues: $oldValues,
            newValues: $item->fresh()->toArray(),
            familyId: $item->family_id,
            familyMemberId: $item->wishlist?->family_member_id,
        );

        return $item->refresh();
    }

    /**
     * Delete a wishlist item.
     */
    public function deleteItem(WishlistItem $item): void
    {
        $oldValues = $item->toArray();
        $familyId = $item->family_id;
        $memberId = $item->wishlist?->family_member_id;

        $item->delete();

        $this->auditService->log(
            action: 'wishlist_item.deleted',
            oldValues: $oldValues,
            familyId: $familyId,
            familyMemberId: $memberId,
        );
    }

    /**
     * Strict privacy check: a member can view a wishlist ONLY if they are the owner of the wishlist
     * OR they are the assigned Secret Santa giver to `$targetMemberId` in the event's active completed draw.
     */
    public function canMemberViewWishlist(Event $event, int $viewerMemberId, int $targetMemberId): bool
    {
        if ($viewerMemberId === $targetMemberId) {
            return EventParticipant::query()
                ->where('family_id', $event->family_id)
                ->where('event_id', $event->id)
                ->where('family_member_id', $viewerMemberId)
                ->exists();
        }

        $activeDraw = $event->activeDraw()->first();
        if ($activeDraw === null) {
            return false;
        }

        return DrawAssignment::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->where('draw_id', $activeDraw->id)
            ->where('giver_member_id', $viewerMemberId)
            ->where('receiver_member_id', $targetMemberId)
            ->exists();
    }

    /**
     * Retrieve a participant's wishlist for a viewer, enforcing strict Secret Santa authorization.
     *
     * @throws AuthorizationException
     */
    public function getWishlistForViewer(Event $event, int $viewerMemberId, int $targetMemberId): ?Wishlist
    {
        if (! $this->canMemberViewWishlist($event, $viewerMemberId, $targetMemberId)) {
            throw new AuthorizationException(
                'No tiene autorización para ver la lista de deseos de este integrante.'
            );
        }

        return Wishlist::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->where('family_member_id', $targetMemberId)
            ->with('items')
            ->first();
    }
}
