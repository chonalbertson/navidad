<?php

namespace App\Services;

use App\Models\DrawAssignment;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\FamilyMember;
use App\Models\Wishlist;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ParticipantService
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_DECLINED = 'declined';

    public function __construct(
        protected AuditService $auditService,
    ) {}

    /**
     * Incorporate a family member into an event.
     * Prevents silent modification if an active draw already exists.
     */
    public function addParticipant(
        Event $event,
        FamilyMember $member,
        string $status = self::STATUS_CONFIRMED,
        ?string $notes = null,
    ): EventParticipant {
        if ($member->family_id !== $event->family_id) {
            throw new InvalidArgumentException('El integrante no pertenece a la misma familia del evento.');
        }

        $this->assertEventModifiable($event);

        return DB::transaction(function () use ($event, $member, $status, $notes): EventParticipant {
            $participant = EventParticipant::updateOrCreate(
                [
                    'event_id' => $event->id,
                    'family_member_id' => $member->id,
                ],
                [
                    'family_id' => $event->family_id,
                    'status' => $status,
                    'confirmed_at' => $status === self::STATUS_CONFIRMED ? now() : null,
                    'notes' => $notes,
                ]
            );

            Wishlist::firstOrCreate(
                [
                    'family_id' => $event->family_id,
                    'event_id' => $event->id,
                    'event_participant_id' => $participant->id,
                    'family_member_id' => $member->id,
                ],
                [
                    'title' => "Lista de deseos de {$member->first_name}",
                ]
            );

            $this->auditService->log(
                action: 'event_participant.added',
                auditable: $participant,
                newValues: [
                    'event_id' => $event->id,
                    'family_member_id' => $member->id,
                    'status' => $status,
                ],
                familyId: $event->family_id,
                familyMemberId: $member->id,
            );

            return $participant;
        });
    }

    /**
     * Incorporate multiple family members into an event at once.
     *
     * @param  array<int, int>  $memberIds
     * @return Collection<int, EventParticipant>
     */
    public function syncParticipants(
        Event $event,
        array $memberIds,
        string $defaultStatus = self::STATUS_CONFIRMED,
    ): Collection {
        $this->assertEventModifiable($event);

        $members = FamilyMember::query()
            ->where('family_id', $event->family_id)
            ->whereIn('id', $memberIds)
            ->get();

        if ($members->count() !== count(array_unique($memberIds))) {
            throw new InvalidArgumentException('Uno o más integrantes seleccionados no pertenecen a la familia del evento.');
        }

        return DB::transaction(function () use ($event, $members, $defaultStatus): Collection {
            $result = collect();

            foreach ($members as $member) {
                $result->push($this->addParticipant($event, $member, $defaultStatus));
            }

            return $result;
        });
    }

    /**
     * Remove a participant from an event before the draw is executed.
     */
    public function removeParticipant(Event $event, EventParticipant $participant): void
    {
        if ($participant->event_id !== $event->id || $participant->family_id !== $event->family_id) {
            throw new InvalidArgumentException('El participante no pertenece a este evento.');
        }

        $this->assertEventModifiable($event);

        DB::transaction(function () use ($event, $participant): void {
            $memberId = $participant->family_member_id;
            $participant->delete();

            $this->auditService->log(
                action: 'event_participant.removed',
                oldValues: [
                    'event_id' => $event->id,
                    'family_member_id' => $memberId,
                ],
                familyId: $event->family_id,
                familyMemberId: $memberId,
            );
        });
    }

    /**
     * Confirm a participant's attendance in an event.
     */
    public function confirmParticipant(EventParticipant $participant): EventParticipant
    {
        $event = $participant->event;
        $this->assertEventModifiable($event);

        $participant->update([
            'status' => self::STATUS_CONFIRMED,
            'confirmed_at' => now(),
        ]);

        return $participant->refresh();
    }

    /**
     * Record that a participant has revealed their Secret Santa assignment.
     */
    public function recordReveal(EventParticipant $participant, ?string $ipAddress = null): DrawAssignment
    {
        $activeDraw = $participant->event->activeDraw;

        if ($activeDraw === null) {
            throw new DomainException('Aún no existe un sorteo activo para este evento.');
        }

        /** @var DrawAssignment|null $assignment */
        $assignment = DrawAssignment::query()
            ->where('draw_id', $activeDraw->id)
            ->where('giver_participant_id', $participant->id)
            ->with(['receiverMember', 'receiverParticipant.wishlist.items'])
            ->first();

        if ($assignment === null) {
            throw new DomainException('No se encontró una asignación para este participante en el sorteo actual.');
        }

        DB::transaction(function () use ($participant, $assignment, $ipAddress): void {
            $now = now();

            $participant->update([
                'has_revealed' => true,
                'first_revealed_at' => $participant->first_revealed_at ?? $now,
                'reveal_count' => $participant->reveal_count + 1,
            ]);

            if (! $assignment->is_revealed) {
                $assignment->update([
                    'is_revealed' => true,
                    'revealed_at' => $now,
                    'revealed_ip' => $ipAddress,
                ]);
            }
        });

        return $assignment->refresh();
    }

    /**
     * Get all pending participants for an event.
     *
     * @return Collection<int, EventParticipant>
     */
    public function getPendingParticipants(Event $event): Collection
    {
        return EventParticipant::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->where('status', self::STATUS_PENDING)
            ->with('member')
            ->get();
    }

    /**
     * Get participation and reveal statistics for the admin dashboard (without leaking assignments).
     *
     * @return array{
     *     total: int,
     *     confirmed: int,
     *     pending: int,
     *     declined: int,
     *     revealed: int,
     *     unrevealed: int
     * }
     */
    public function getParticipationStats(Event $event): array
    {
        $participants = EventParticipant::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->get();

        $confirmed = $participants->where('status', self::STATUS_CONFIRMED);

        return [
            'total' => $participants->count(),
            'confirmed' => $confirmed->count(),
            'pending' => $participants->where('status', self::STATUS_PENDING)->count(),
            'declined' => $participants->where('status', self::STATUS_DECLINED)->count(),
            'revealed' => $confirmed->where('has_revealed', true)->count(),
            'unrevealed' => $confirmed->where('has_revealed', false)->count(),
        ];
    }

    /**
     * Ensure an event does not have a locked/completed draw before adding or removing participants.
     */
    public function assertEventModifiable(Event $event): void
    {
        if (
            in_array($event->status, [EventService::STATUS_DRAWN, EventService::STATUS_CELEBRATING, EventService::STATUS_FINISHED], true)
            || $event->is_locked
            || $event->activeDraw()->exists()
        ) {
            throw new DomainException(
                'El evento ya cuenta con un sorteo cerrado. Para agregar o quitar participantes debe anular primero el sorteo vigente mediante el procedimiento administrativo.'
            );
        }
    }
}
