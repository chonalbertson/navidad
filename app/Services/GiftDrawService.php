<?php

namespace App\Services;

use App\Exceptions\ImpossibleDrawException;
use App\Models\Draw;
use App\Models\DrawAssignment;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Random\Engine\Mt19937;
use Random\Engine\Secure;
use Random\Randomizer;

class GiftDrawService
{
    public const ALGORITHM_VERSION = 'v1.0-csprng-backtrack-mrv';

    public function __construct(
        protected GiftDrawFeasibilityService $feasibilityService,
        protected GiftDrawValidatorService $validatorService,
        protected AuditService $auditService,
    ) {}

    /**
     * Execute the Secret Santa draw for an event with strict mathematical validation,
     * cryptographic randomness (or deterministic seed for tests), and concurrency lock.
     */
    public function executeDraw(Event $event, ?User $executor = null, ?int $seed = null): Draw
    {
        $randomizer = $seed !== null
            ? new Randomizer(new Mt19937($seed))
            : new Randomizer(new Secure);

        $feasibilityFailure = null;

        /** @var Draw|null $draw */
        $draw = DB::transaction(function () use ($event, $executor, $seed, $randomizer, &$feasibilityFailure): ?Draw {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::query()
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedEvent->is_locked) {
                throw new DomainException('El evento se encuentra bloqueado y no permite ejecutar un nuevo sorteo.');
            }

            if ($lockedEvent->activeDraw()->exists()) {
                throw new DomainException(
                    'Ya existe un sorteo activo completado para este evento. Debe anular el sorteo vigente antes de ejecutar uno nuevo.'
                );
            }

            $feasibility = $this->feasibilityService->analyzeFeasibility($lockedEvent);

            if (! $feasibility['feasible']) {
                $feasibilityFailure = $feasibility;

                return null;
            }

            /** @var array<int, int> $memberIds */
            $memberIds = $feasibility['member_ids'];
            /** @var array<int, array<int, bool>> $matrix */
            $matrix = $feasibility['matrix'];

            $assignmentMap = $this->solveRandomBijection($memberIds, $matrix, $randomizer);

            if ($assignmentMap === null) {
                $feasibilityFailure = $feasibility;

                return null;
            }

            $validation = $this->validatorService->validateAssignmentMap($lockedEvent, $assignmentMap, $matrix);

            if (! $validation['valid']) {
                throw new DomainException(
                    'Error de validación matemática post-sorteo: '.implode(' ', $validation['errors'])
                );
            }

            $participantsByMemberId = EventParticipant::query()
                ->where('family_id', $lockedEvent->family_id)
                ->where('event_id', $lockedEvent->id)
                ->where('status', ParticipantService::STATUS_CONFIRMED)
                ->get()
                ->keyBy('family_member_id');

            $nextVersion = ((int) Draw::query()
                ->where('family_id', $lockedEvent->family_id)
                ->where('event_id', $lockedEvent->id)
                ->max('version_number')) + 1;

            $restrictionsSnapshot = [
                'restriction_settings' => $lockedEvent->restriction_settings,
                'active_restrictions' => $lockedEvent->restrictions()
                    ->where('is_active', true)
                    ->get(['id', 'rule_type', 'giver_member_id', 'receiver_member_id', 'is_bidirectional', 'is_exception', 'reason'])
                    ->toArray(),
                'seeded' => $seed !== null,
                'repeat_previous_year_relaxed' => (bool) ($feasibility['repeat_previous_year_relaxed'] ?? false),
                'warnings' => $feasibility['warnings'] ?? [],
            ];

            $createdDraw = Draw::create([
                'family_id' => $lockedEvent->family_id,
                'event_id' => $lockedEvent->id,
                'version_number' => $nextVersion,
                'algorithm_version' => self::ALGORITHM_VERSION,
                'status' => 'completed',
                'participants_count' => count($memberIds),
                'restrictions_snapshot' => $restrictionsSnapshot,
                'compatibility_stats' => $feasibility['stats'],
                'executed_by' => $executor?->id,
                'executed_at' => now(),
                'verification_hash' => $validation['verification_hash'],
            ]);

            foreach ($assignmentMap as $giverMemberId => $receiverMemberId) {
                /** @var EventParticipant $giverParticipant */
                $giverParticipant = $participantsByMemberId->get($giverMemberId);
                /** @var EventParticipant $receiverParticipant */
                $receiverParticipant = $participantsByMemberId->get($receiverMemberId);

                DrawAssignment::create([
                    'family_id' => $lockedEvent->family_id,
                    'event_id' => $lockedEvent->id,
                    'draw_id' => $createdDraw->id,
                    'giver_participant_id' => $giverParticipant->id,
                    'receiver_participant_id' => $receiverParticipant->id,
                    'giver_member_id' => $giverMemberId,
                    'receiver_member_id' => $receiverMemberId,
                    'is_revealed' => false,
                ]);
            }

            // Reset participant reveal tracking for the newly executed draw
            EventParticipant::query()
                ->where('family_id', $lockedEvent->family_id)
                ->where('event_id', $lockedEvent->id)
                ->update([
                    'has_revealed' => false,
                    'first_revealed_at' => null,
                    'reveal_count' => 0,
                ]);

            $lockedEvent->update([
                'status' => EventService::STATUS_DRAWN,
            ]);

            $this->auditService->logDrawAction(
                event: $lockedEvent,
                action: 'draw_executed',
                draw: $createdDraw,
                metadata: [
                    'version_number' => $nextVersion,
                    'participants_count' => count($memberIds),
                    'verification_hash' => $validation['verification_hash'],
                    'repeat_previous_year_relaxed' => (bool) ($feasibility['repeat_previous_year_relaxed'] ?? false),
                    'stats' => $feasibility['stats'],
                ],
                userId: $executor?->id,
                algorithmVersion: self::ALGORITHM_VERSION,
            );

            $this->auditService->log(
                action: 'draw.executed',
                auditable: $createdDraw,
                newValues: [
                    'event_id' => $lockedEvent->id,
                    'version_number' => $nextVersion,
                    'participants_count' => count($memberIds),
                    'verification_hash' => $validation['verification_hash'],
                ],
                familyId: $lockedEvent->family_id,
                userId: $executor?->id,
            );

            return $createdDraw->fresh(['assignments']);
        });

        if ($feasibilityFailure !== null || $draw === null) {
            $this->auditService->logDrawAction(
                event: $event,
                action: 'draw_failed',
                draw: null,
                metadata: [
                    'conflicts' => $feasibilityFailure['conflicts'] ?? [],
                    'recommendations' => $feasibilityFailure['recommendations'] ?? [],
                    'stats' => $feasibilityFailure['stats'] ?? [],
                ],
                userId: $executor?->id,
                algorithmVersion: self::ALGORITHM_VERSION,
            );

            $this->auditService->log(
                action: 'draw.failed',
                auditable: $event,
                newValues: [
                    'conflicts' => $feasibilityFailure['conflicts'] ?? [],
                ],
                familyId: $event->family_id,
                userId: $executor?->id,
            );

            throw new ImpossibleDrawException(
                message: 'No existe ninguna combinación matemática válida para ejecutar el sorteo con las restricciones actuales.',
                conflicts: $feasibilityFailure['conflicts'] ?? [],
                recommendations: $feasibilityFailure['recommendations'] ?? [],
                feasibilityReport: $feasibilityFailure ?? [],
            );
        }

        return $draw;
    }

    /**
     * Controlled administrative annulment of a completed draw.
     * Marks the draw as annulled, resets event status to ready, and records full audit trail.
     */
    public function annulDraw(Draw $draw, User $admin, string $reason): Draw
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new InvalidArgumentException('Debe especificar un motivo válido para anular el sorteo.');
        }

        if ($draw->status === 'annulled') {
            throw new DomainException('Este sorteo ya fue anulado previamente.');
        }

        return DB::transaction(function () use ($draw, $admin, $trimmedReason): Draw {
            $event = Event::query()
                ->whereKey($draw->event_id)
                ->lockForUpdate()
                ->firstOrFail();

            $draw->update([
                'status' => 'annulled',
                'annulled_by' => $admin->id,
                'annulled_at' => now(),
                'annulment_reason' => $trimmedReason,
            ]);

            EventParticipant::query()
                ->where('family_id', $event->family_id)
                ->where('event_id', $event->id)
                ->update([
                    'has_revealed' => false,
                    'first_revealed_at' => null,
                    'reveal_count' => 0,
                ]);

            $event->update([
                'status' => EventService::STATUS_READY,
                'is_locked' => false,
            ]);

            $this->auditService->logDrawAction(
                event: $event,
                action: 'draw_annulled',
                draw: $draw,
                metadata: [
                    'reason' => $trimmedReason,
                    'annulled_by' => $admin->id,
                    'version_number' => $draw->version_number,
                ],
                userId: $admin->id,
                algorithmVersion: $draw->algorithm_version,
            );

            $this->auditService->log(
                action: 'draw.annulled',
                auditable: $draw,
                oldValues: ['status' => 'completed'],
                newValues: [
                    'status' => 'annulled',
                    'annulled_by' => $admin->id,
                    'annulment_reason' => $trimmedReason,
                ],
                familyId: $event->family_id,
                userId: $admin->id,
            );

            return $draw->refresh();
        });
    }

    /**
     * Reveal the Secret Santa assignment for an authenticated participant.
     */
    public function revealAssignmentForParticipant(EventParticipant $participant, ?string $ip = null): DrawAssignment
    {
        $event = $participant->event;
        $activeDraw = $event->activeDraw;

        if ($activeDraw === null) {
            throw new DomainException('Aún no existe un sorteo activo para este evento.');
        }

        /** @var DrawAssignment|null $assignment */
        $assignment = DrawAssignment::query()
            ->where('family_id', $participant->family_id)
            ->where('event_id', $participant->event_id)
            ->where('draw_id', $activeDraw->id)
            ->where('giver_participant_id', $participant->id)
            ->first();

        if ($assignment === null) {
            throw new DomainException('No se encontró una asignación para este participante en el sorteo actual.');
        }

        DB::transaction(function () use ($participant, $assignment, $event, $activeDraw, $ip): void {
            $now = now();

            $participant->update([
                'has_revealed' => true,
                'first_revealed_at' => $participant->first_revealed_at ?? $now,
                'reveal_count' => $participant->reveal_count + 1,
            ]);

            $assignment->update([
                'is_revealed' => true,
                'revealed_at' => $assignment->revealed_at ?? $now,
                'revealed_ip' => $ip ?? $assignment->revealed_ip,
            ]);

            $this->auditService->logDrawAction(
                event: $event,
                action: 'assignment_revealed',
                draw: $activeDraw,
                metadata: [
                    'participant_id' => $participant->id,
                    'giver_member_id' => $participant->family_member_id,
                    'reveal_count' => $participant->reveal_count,
                ],
                userId: null,
                algorithmVersion: $activeDraw->algorithm_version,
            );

            $this->auditService->log(
                action: 'draw_assignment.revealed',
                auditable: $assignment,
                newValues: [
                    'participant_id' => $participant->id,
                    'reveal_count' => $participant->reveal_count,
                ],
                familyId: $participant->family_id,
                familyMemberId: $participant->family_member_id,
            );
        });

        return $assignment->fresh(['receiverMember', 'receiverParticipant.wishlist.items']);
    }

    /**
     * Solve a randomized valid bijection using Backtracking + MRV (Minimum Remaining Values)
     * heuristic + Bipartite Matching lookahead pruning.
     *
     * @param  array<int, int>  $memberIds
     * @param  array<int, array<int, bool>>  $matrix
     * @return array<int, int>|null
     */
    protected function solveRandomBijection(
        array $memberIds,
        array $matrix,
        Randomizer $randomizer,
    ): ?array {
        /** @var array<int, int> $assignment */
        $assignment = [];
        $unassignedGivers = $randomizer->shuffleArray($memberIds);
        $availableReceivers = $randomizer->shuffleArray($memberIds);

        $solved = $this->backtrackMrv(
            $unassignedGivers,
            $availableReceivers,
            $matrix,
            $randomizer,
            $assignment
        );

        return $solved ? $assignment : null;
    }

    /**
     * Recursive MRV backtracking solver with Hall's Marriage Condition lookahead pruning.
     *
     * @param  array<int, int>  $unassignedGivers
     * @param  array<int, int>  $availableReceivers
     * @param  array<int, array<int, bool>>  $matrix
     * @param  array<int, int>  $assignment
     */
    protected function backtrackMrv(
        array $unassignedGivers,
        array $availableReceivers,
        array $matrix,
        Randomizer $randomizer,
        array &$assignment,
    ): bool {
        if ($unassignedGivers === []) {
            return true;
        }

        // MRV heuristic: select the unassigned giver with the fewest valid available receivers
        $bestGiver = null;
        $bestCandidates = null;
        $minCount = PHP_INT_MAX;

        $shuffledGivers = $randomizer->shuffleArray($unassignedGivers);

        foreach ($shuffledGivers as $giverId) {
            $candidates = [];
            foreach ($availableReceivers as $receiverId) {
                if (! empty($matrix[$giverId][$receiverId])) {
                    $candidates[] = $receiverId;
                }
            }

            $candidateCount = count($candidates);
            if ($candidateCount === 0) {
                return false;
            }

            if ($candidateCount < $minCount) {
                $minCount = $candidateCount;
                $bestGiver = $giverId;
                $bestCandidates = $candidates;

                if ($minCount === 1) {
                    break;
                }
            }
        }

        if ($bestGiver === null || $bestCandidates === null) {
            return false;
        }

        $shuffledCandidates = $randomizer->shuffleArray($bestCandidates);
        $remainingGivers = array_values(array_filter(
            $unassignedGivers,
            fn (int $g): bool => $g !== $bestGiver
        ));

        foreach ($shuffledCandidates as $receiverId) {
            $remainingReceivers = array_values(array_filter(
                $availableReceivers,
                fn (int $r): bool => $r !== $receiverId
            ));

            // Bipartite matching lookahead pruning guarantees we never enter a dead-end subgraph
            if (! $this->feasibilityService->canCompletePartialAssignment($remainingGivers, $remainingReceivers, $matrix)) {
                continue;
            }

            $assignment[$bestGiver] = $receiverId;

            if ($this->backtrackMrv($remainingGivers, $remainingReceivers, $matrix, $randomizer, $assignment)) {
                return true;
            }

            unset($assignment[$bestGiver]);
        }

        return false;
    }
}
