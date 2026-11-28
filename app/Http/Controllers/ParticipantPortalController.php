<?php

namespace App\Http\Controllers;

use App\Models\DrawAssignment;
use App\Models\EventParticipant;
use App\Models\WishlistItem;
use App\Services\AuditService;
use App\Services\GiftDrawService;
use App\Services\MediaService;
use App\Services\SecretMessageService;
use App\Services\WishlistService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class ParticipantPortalController extends Controller
{
    /**
     * Render the participant's private Christmas Gift Reveal portal (/my-gift).
     *
     * CRITICAL SECURITY GUARANTEE:
     * When `$participant->has_revealed` is false, this method NEVER queries or passes
     * the assigned recipient's name, ID, photo, bio, or wishlist to the Blade view or JS payload.
     */
    public function myGift(Request $request, WishlistService $wishlistService): View
    {
        /** @var EventParticipant $participant */
        $participant = $request->attributes->get('participant');
        $event = $participant->event;
        $member = $participant->member;

        $activeDrawExists = $event->activeDraw()->exists();
        $hasRevealed = (bool) $participant->has_revealed;

        $revealedRecipient = null;
        $recipientWishlistItems = collect();

        if ($hasRevealed && $activeDrawExists) {
            $activeDraw = $event->activeDraw;
            /** @var DrawAssignment|null $assignment */
            $assignment = DrawAssignment::query()
                ->where('family_id', $participant->family_id)
                ->where('event_id', $participant->event_id)
                ->where('draw_id', $activeDraw->id)
                ->where('giver_participant_id', $participant->id)
                ->with('receiverMember')
                ->first();

            if ($assignment !== null && $assignment->receiverMember !== null) {
                $revealedRecipient = $assignment->receiverMember;

                try {
                    $recipientWishlist = $wishlistService->getWishlistForViewer(
                        $event,
                        (int) $participant->family_member_id,
                        (int) $revealedRecipient->id
                    );
                    $recipientWishlistItems = $recipientWishlist?->items ?? collect();
                } catch (AuthorizationException) {
                    $recipientWishlistItems = collect();
                }
            }
        }

        return view('participant.my-gift', [
            'participant' => $participant,
            'event' => $event,
            'member' => $member,
            'activeDrawExists' => $activeDrawExists,
            'hasRevealed' => $hasRevealed,
            'revealedRecipient' => $revealedRecipient,
            'recipientWishlistItems' => $recipientWishlistItems,
        ]);
    }

    /**
     * Execute the authenticated Secret Santa assignment reveal action (/my-gift/reveal).
     */
    public function revealGift(
        Request $request,
        GiftDrawService $giftDrawService,
    ): JsonResponse|RedirectResponse {
        /** @var EventParticipant $participant */
        $participant = $request->attributes->get('participant');

        try {
            $assignment = $giftDrawService->revealAssignmentForParticipant(
                participant: $participant,
                ip: (string) $request->ip()
            );
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'revealed' => false,
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return redirect()->route('participant.my-gift')
                ->withErrors(['reveal' => $exception->getMessage()]);
        }

        $recipient = $assignment->receiverMember;
        $wishlistItems = $assignment->receiverParticipant?->wishlist?->items ?? collect();

        if ($request->expectsJson()) {
            return response()->json([
                'revealed' => true,
                'headline' => '¡FELICIDADES!',
                'subheadline' => 'Este año tienes una misión especial.',
                'intro' => 'Tu amigo secreto es...',
                'recipient' => [
                    'id' => $recipient?->id,
                    'full_name' => $recipient?->full_name,
                    'first_name' => $recipient?->first_name,
                    'nickname' => $recipient?->nickname,
                    'bio' => $recipient?->bio,
                    'photo_url' => $recipient !== null
                        ? route('media.member-photo', ['family' => $participant->family_id, 'member' => $recipient->id])
                        : null,
                ],
                'budget' => [
                    'min' => number_format((float) $participant->event->min_budget, 2),
                    'max' => number_format((float) $participant->event->max_budget, 2),
                    'currency' => $participant->event->currency ?: 'PEN',
                    'symbol' => 'S/',
                ],
                'wishlist_items' => $wishlistItems->map(fn (WishlistItem $item): array => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'description' => $item->description,
                    'priority' => $item->priority,
                    'estimated_price' => $item->estimated_price !== null
                        ? number_format((float) $item->estimated_price, 2)
                        : null,
                    'reference_url' => $item->reference_url,
                    'comments' => $item->comments,
                ])->values()->all(),
            ]);
        }

        return redirect()->route('participant.my-gift')
            ->with('just_revealed', true)
            ->with('status', '¡Tu Amigo Secreto ha sido revelado!');
    }

    /**
     * Display the participant's own wishlist and, if revealed, their assigned recipient's wishlist.
     */
    public function myWishlist(Request $request, WishlistService $wishlistService): View
    {
        /** @var EventParticipant $participant */
        $participant = $request->attributes->get('participant');
        $event = $participant->event;

        $myWishlist = $wishlistService->getOrCreateWishlist($participant)->load('items');

        $assignedRecipient = null;
        $recipientWishlist = null;

        if ($participant->has_revealed && $event->activeDraw !== null) {
            /** @var DrawAssignment|null $assignment */
            $assignment = DrawAssignment::query()
                ->where('family_id', $participant->family_id)
                ->where('event_id', $participant->event_id)
                ->where('draw_id', $event->activeDraw->id)
                ->where('giver_participant_id', $participant->id)
                ->with('receiverMember')
                ->first();

            if ($assignment !== null && $assignment->receiverMember !== null) {
                $assignedRecipient = $assignment->receiverMember;

                try {
                    $recipientWishlist = $wishlistService->getWishlistForViewer(
                        $event,
                        (int) $participant->family_member_id,
                        (int) $assignedRecipient->id
                    );
                } catch (AuthorizationException) {
                    $recipientWishlist = null;
                }
            }
        }

        return view('participant.my-wishlist', [
            'participant' => $participant,
            'event' => $event,
            'member' => $participant->member,
            'myWishlist' => $myWishlist,
            'assignedRecipient' => $assignedRecipient,
            'recipientWishlist' => $recipientWishlist,
        ]);
    }

    /**
     * Add a new gift wish to the participant's wishlist.
     */
    public function storeWishlistItem(
        Request $request,
        WishlistService $wishlistService,
    ): RedirectResponse|JsonResponse {
        /** @var EventParticipant $participant */
        $participant = $request->attributes->get('participant');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'priority' => ['nullable', 'string', 'in:high,medium,low'],
            'reference_url' => ['nullable', 'url', 'max:500'],
            'estimated_price' => ['nullable', 'numeric', 'min:0'],
            'comments' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $item = $wishlistService->addItem($participant, $validated);
        } catch (InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return redirect()->back()->withInput()->withErrors(['wishlist' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'created' => true,
                'item' => $item,
            ]);
        }

        return redirect()->route('participant.my-wishlist')
            ->with('status', "Deseo \"{$item->name}\" agregado a tu lista navideña.");
    }

    /**
     * Update an existing item on the participant's wishlist.
     */
    public function updateWishlistItem(
        Request $request,
        WishlistItem $item,
        WishlistService $wishlistService,
    ): RedirectResponse|JsonResponse {
        /** @var EventParticipant $participant */
        $participant = $request->attributes->get('participant');

        $item->loadMissing('wishlist');
        if (
            $item->wishlist === null
            || (int) $item->wishlist->event_participant_id !== (int) $participant->id
            || (int) $item->family_id !== (int) $participant->family_id
        ) {
            abort(403, 'No tiene permiso para modificar este deseo.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'priority' => ['nullable', 'string', 'in:high,medium,low'],
            'reference_url' => ['nullable', 'url', 'max:500'],
            'estimated_price' => ['nullable', 'numeric', 'min:0'],
            'comments' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $wishlistService->updateItem($item, $validated);

        if ($request->expectsJson()) {
            return response()->json([
                'updated' => true,
                'item' => $updated,
            ]);
        }

        return redirect()->route('participant.my-wishlist')
            ->with('status', "Deseo \"{$updated->name}\" actualizado.");
    }

    /**
     * Delete an item from the participant's wishlist.
     */
    public function destroyWishlistItem(
        Request $request,
        WishlistItem $item,
        WishlistService $wishlistService,
    ): RedirectResponse|JsonResponse {
        /** @var EventParticipant $participant */
        $participant = $request->attributes->get('participant');

        $item->loadMissing('wishlist');
        if (
            $item->wishlist === null
            || (int) $item->wishlist->event_participant_id !== (int) $participant->id
            || (int) $item->family_id !== (int) $participant->family_id
        ) {
            abort(403, 'No tiene permiso para eliminar este deseo.');
        }

        $wishlistService->deleteItem($item);

        if ($request->expectsJson()) {
            return response()->json(['deleted' => true]);
        }

        return redirect()->route('participant.my-wishlist')
            ->with('status', 'Deseo eliminado de tu lista.');
    }

    /**
     * Display the participant's anonymous secret messaging center (/my-messages).
     */
    public function myMessages(
        Request $request,
        SecretMessageService $secretMessageService,
    ): View {
        /** @var EventParticipant $participant */
        $participant = $request->attributes->get('participant');
        $event = $participant->event;
        $member = $participant->member;

        $secretMessageService->markAsRead($event, (int) $member->id);
        $conversation = $secretMessageService->getConversationForParticipant($event, (int) $member->id);

        $revealedRecipientName = null;
        if ($participant->has_revealed && $event->activeDraw !== null) {
            $assignment = DrawAssignment::query()
                ->where('family_id', $participant->family_id)
                ->where('event_id', $participant->event_id)
                ->where('draw_id', $event->activeDraw->id)
                ->where('giver_participant_id', $participant->id)
                ->with('receiverMember')
                ->first();

            $revealedRecipientName = $assignment?->receiverMember?->full_name;
        }

        return view('participant.my-messages', [
            'participant' => $participant,
            'event' => $event,
            'member' => $member,
            'conversation' => $conversation,
            'revealedRecipientName' => $revealedRecipientName,
            'activeDrawExists' => $event->activeDraw()->exists(),
        ]);
    }

    /**
     * Send an anonymous secret message to either the assigned recipient or one's Secret Santa.
     */
    public function sendMessage(
        Request $request,
        SecretMessageService $secretMessageService,
    ): RedirectResponse|JsonResponse {
        /** @var EventParticipant $participant */
        $participant = $request->attributes->get('participant');
        $event = $participant->event;

        $validated = $request->validate([
            'direction' => ['required', 'string', 'in:giver_to_receiver,receiver_to_giver'],
            'message' => ['required', 'string', 'min:1', 'max:1000'],
        ]);

        try {
            $secretMessage = $secretMessageService->sendMessage(
                event: $event,
                senderMemberId: (int) $participant->family_member_id,
                direction: $validated['direction'],
                messageText: $validated['message'],
            );
        } catch (DomainException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return redirect()->back()->withInput()->withErrors(['message' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'sent' => true,
                'id' => $secretMessage->id,
                'direction' => $secretMessage->direction,
                'sender_alias' => 'Tú',
                'message' => $secretMessage->message,
                'created_at' => $secretMessage->created_at?->toIso8601String(),
            ]);
        }

        return redirect()->route('participant.my-messages')
            ->with('status', '¡Mensaje secreto enviado de forma anónima!');
    }

    /**
     * Display the participant's personal profile and event participation history (/my-profile).
     */
    public function myProfile(Request $request): View
    {
        /** @var EventParticipant $participant */
        $participant = $request->attributes->get('participant');
        $member = $participant->member;

        $history = EventParticipant::query()
            ->where('family_id', $participant->family_id)
            ->where('family_member_id', $member->id)
            ->with('event')
            ->orderByDesc('id')
            ->get();

        return view('participant.my-profile', [
            'participant' => $participant,
            'event' => $participant->event,
            'member' => $member,
            'history' => $history,
        ]);
    }

    /**
     * Update the participant's personal bio, nickname, contact phone, and profile photo.
     */
    public function updateProfile(
        Request $request,
        MediaService $mediaService,
        AuditService $auditService,
    ): RedirectResponse {
        /** @var EventParticipant $participant */
        $participant = $request->attributes->get('participant');
        $member = $participant->member;

        $validated = $request->validate([
            'nickname' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);

        $oldValues = $member->only(['nickname', 'phone', 'email', 'bio']);

        $member->update([
            'nickname' => $validated['nickname'] ?? $member->nickname,
            'phone' => $validated['phone'] ?? $member->phone,
            'email' => $validated['email'] ?? $member->email,
            'bio' => $validated['bio'] ?? $member->bio,
        ]);

        if ($request->hasFile('photo')) {
            try {
                $mediaService->uploadMemberPhoto($member, $request->file('photo'));
            } catch (InvalidArgumentException $exception) {
                return redirect()->back()->withErrors(['photo' => $exception->getMessage()]);
            }
        }

        $auditService->log(
            action: 'participant.profile_updated',
            auditable: $member,
            oldValues: $oldValues,
            newValues: $member->only(['nickname', 'phone', 'email', 'bio']),
            familyId: $participant->family_id,
            familyMemberId: $member->id,
        );

        return redirect()->route('participant.my-profile')
            ->with('status', 'Tu perfil familiar ha sido actualizado.');
    }
}
