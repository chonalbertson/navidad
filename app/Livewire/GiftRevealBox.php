<?php

namespace App\Livewire;

use App\Models\EventParticipant;
use App\Services\GiftDrawService;
use Livewire\Component;

class GiftRevealBox extends Component
{
    public int $participantId;

    public bool $isRevealed = false;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $recipientData = null;

    public function mount(EventParticipant $participant): void
    {
        $this->participantId = $participant->id;
        $this->isRevealed = (bool) $participant->has_revealed;

        if ($this->isRevealed) {
            $this->loadRevealedAssignment($participant);
        }
    }

    public function reveal(GiftDrawService $giftDrawService): void
    {
        $participant = EventParticipant::query()
            ->with(['event.activeDraw', 'member'])
            ->findOrFail($this->participantId);

        $assignment = $giftDrawService->revealAssignmentForParticipant($participant, request()->ip());
        $this->isRevealed = true;
        $this->formatAssignmentPayload($assignment);
    }

    protected function loadRevealedAssignment(EventParticipant $participant): void
    {
        $activeDraw = $participant->event?->activeDraw;
        if ($activeDraw === null) {
            return;
        }

        $assignment = $activeDraw->assignments()
            ->where('giver_participant_id', $participant->id)
            ->with(['receiverMember', 'receiverParticipant.wishlist.items'])
            ->first();

        if ($assignment !== null) {
            $this->formatAssignmentPayload($assignment);
        }
    }

    protected function formatAssignmentPayload($assignment): void
    {
        $receiver = $assignment->receiverMember;
        if ($receiver === null) {
            return;
        }

        $this->recipientData = [
            'full_name' => $receiver->full_name,
            'nickname' => $receiver->nickname,
            'bio' => $receiver->bio,
        ];
    }

    public function render()
    {
        return view('livewire.gift-reveal-box');
    }
}
