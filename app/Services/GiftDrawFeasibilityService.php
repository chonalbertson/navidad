<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\EventRestriction;
use App\Models\FamilyMember;

class GiftDrawFeasibilityService
{
    public function __construct(
        protected RelationshipResolverService $relationshipResolver,
    ) {}

    /**
     * Build the N x N boolean compatibility matrix and analyze mathematical feasibility
     * of a complete Secret Santa permutation using Maximum Bipartite Matching.
     *
     * @return array{
     *     feasible: bool,
     *     participants_count: int,
     *     member_ids: array<int, int>,
     *     matrix: array<int, array<int, bool>>,
     *     conflicts: array<int, array<string, mixed>>,
     *     recommendations: array<int, string>,
     *     stats: array<string, mixed>
     * }
     */
    public function analyzeFeasibility(Event $event): array
    {
        $participants = EventParticipant::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->where('status', ParticipantService::STATUS_CONFIRMED)
            ->with('member')
            ->orderBy('family_member_id')
            ->get();

        $count = $participants->count();
        /** @var array<int, int> $memberIds */
        $memberIds = $participants->pluck('family_member_id')->map(fn ($id): int => (int) $id)->values()->all();

        /** @var array<int, FamilyMember> $membersById */
        $membersById = [];
        foreach ($participants as $participant) {
            if ($participant->member !== null) {
                $membersById[(int) $participant->family_member_id] = $participant->member;
            }
        }

        if ($count < 2) {
            return [
                'feasible' => false,
                'participants_count' => $count,
                'member_ids' => $memberIds,
                'matrix' => [],
                'conflicts' => [
                    [
                        'type' => 'insufficient_participants',
                        'message' => 'Se requieren al menos 2 participantes confirmados para realizar el sorteo.',
                    ],
                ],
                'recommendations' => [
                    'Agregue y confirme al menos 2 participantes en el evento antes de ejecutar el sorteo.',
                ],
                'stats' => [
                    'participants_count' => $count,
                    'total_possible_pairs' => 0,
                    'allowed_pairs' => 0,
                    'blocked_pairs' => 0,
                    'max_matching_size' => 0,
                    'density' => 0.0,
                ],
            ];
        }

        $matrixBuild = $this->buildCompatibilityMatrix($event, $memberIds);
        $matrix = $matrixBuild['matrix'];
        $reasonsMap = $matrixBuild['reasons'];

        $conflicts = [];
        $recommendations = [];

        $outDegree = [];
        $inDegree = [];
        $allowedPairs = 0;
        $totalPossibleOffDiagonal = $count * ($count - 1);

        foreach ($memberIds as $id) {
            $outDegree[$id] = 0;
            $inDegree[$id] = 0;
        }

        foreach ($memberIds as $giverId) {
            foreach ($memberIds as $receiverId) {
                if ($giverId === $receiverId) {
                    continue;
                }

                if ($matrix[$giverId][$receiverId]) {
                    $outDegree[$giverId]++;
                    $inDegree[$receiverId]++;
                    $allowedPairs++;
                }
            }
        }

        foreach ($memberIds as $memberId) {
            $memberName = $membersById[$memberId]->full_name ?? "Integrante #{$memberId}";

            if ($outDegree[$memberId] === 0) {
                $conflicts[] = [
                    'type' => 'zero_valid_receivers',
                    'member_id' => $memberId,
                    'member_name' => $memberName,
                    'blocked_reasons' => $reasonsMap[$memberId] ?? [],
                    'message' => "{$memberName} no puede regalarle a ningún participante con las restricciones actuales.",
                ];
                $recommendations[] = "Relaje alguna restricción familiar o agregue una excepción puntual para que {$memberName} tenga destinatarios válidos.";
            }

            if ($inDegree[$memberId] === 0) {
                $conflicts[] = [
                    'type' => 'zero_valid_givers',
                    'member_id' => $memberId,
                    'member_name' => $memberName,
                    'message' => "Ningún participante puede regalarle a {$memberName} con las restricciones actuales.",
                ];
                $recommendations[] = "Autorice al menos un posible dador para {$memberName} o incorpore más integrantes al evento.";
            }
        }

        $matchingResult = $this->computeMaxBipartiteMatching($memberIds, $matrix);
        $maxMatchingSize = $matchingResult['size'];
        $feasible = ($maxMatchingSize === $count) && $conflicts === [];

        if ($maxMatchingSize < $count) {
            $unmatchedGivers = $matchingResult['unmatched_givers'];
            $unmatchedNames = array_map(
                fn (int $id): string => $membersById[$id]->full_name ?? "Integrante #{$id}",
                $unmatchedGivers
            );

            $conflicts[] = [
                'type' => 'hall_marriage_bottleneck',
                'unmatched_giver_ids' => $unmatchedGivers,
                'unmatched_giver_names' => $unmatchedNames,
                'max_matching_size' => $maxMatchingSize,
                'required_size' => $count,
                'message' => sprintf(
                    'Bloqueo combinatorio (Condición de Hall): solo es posible asignar simultáneamente a %d de %d participantes (%s quedan sin emparejar).',
                    $maxMatchingSize,
                    $count,
                    implode(', ', $unmatchedNames)
                ),
            ];

            $recommendations[] = 'Agregue más participantes de otra rama familiar o desactive temporalmente una restricción secundaria (como hermanos o primos).';
        }

        return [
            'feasible' => $feasible,
            'participants_count' => $count,
            'member_ids' => $memberIds,
            'matrix' => $matrix,
            'conflicts' => $conflicts,
            'recommendations' => array_values(array_unique($recommendations)),
            'stats' => [
                'participants_count' => $count,
                'total_possible_pairs' => $totalPossibleOffDiagonal,
                'allowed_pairs' => $allowedPairs,
                'blocked_pairs' => $totalPossibleOffDiagonal - $allowedPairs,
                'max_matching_size' => $maxMatchingSize,
                'density' => $totalPossibleOffDiagonal > 0
                    ? round($allowedPairs / $totalPossibleOffDiagonal, 4)
                    : 0.0,
                'out_degrees' => $outDegree,
                'in_degrees' => $inDegree,
            ],
        ];
    }

    /**
     * Build the compatibility matrix and reasons map for the given confirmed member IDs.
     *
     * @param  array<int, int>|null  $memberIds
     * @return array{
     *     matrix: array<int, array<int, bool>>,
     *     reasons: array<int, array<int, string>>
     * }
     */
    public function buildCompatibilityMatrix(Event $event, ?array $memberIds = null): array
    {
        if ($memberIds === null) {
            $memberIds = EventParticipant::query()
                ->where('family_id', $event->family_id)
                ->where('event_id', $event->id)
                ->where('status', ParticipantService::STATUS_CONFIRMED)
                ->orderBy('family_member_id')
                ->pluck('family_member_id')
                ->map(fn ($id): int => (int) $id)
                ->values()
                ->all();
        }

        $settings = array_merge(
            [
                'forbid_parent_child' => true,
                'forbid_spouses' => true,
                'forbid_siblings' => false,
                'forbid_grandparent_grandchild' => false,
                'forbid_uncle_nephew' => false,
                'forbid_cousins' => false,
            ],
            is_array($event->restriction_settings) ? $event->restriction_settings : []
        );

        $activeRestrictions = EventRestriction::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->where('is_active', true)
            ->get();

        // Check if general family rules are also toggled via EventRestriction records
        $ruleSettingMap = [
            'parent_child' => 'forbid_parent_child',
            'siblings' => 'forbid_siblings',
            'spouses' => 'forbid_spouses',
            'grandparent_grandchild' => 'forbid_grandparent_grandchild',
            'uncle_nephew' => 'forbid_uncle_nephew',
            'cousins' => 'forbid_cousins',
        ];

        foreach ($activeRestrictions as $restriction) {
            if (
                ! $restriction->is_exception
                && $restriction->giver_member_id === null
                && $restriction->receiver_member_id === null
                && isset($ruleSettingMap[$restriction->rule_type])
            ) {
                $settings[$ruleSettingMap[$restriction->rule_type]] = true;
            }
        }

        // Collect all relationship types to forbid from active family settings
        $forbiddenRelationshipTypes = [];
        if (! empty($settings['forbid_parent_child'])) {
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_PARENT;
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_CHILD;
        }
        if (! empty($settings['forbid_siblings'])) {
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_SIBLING;
        }
        if (! empty($settings['forbid_spouses'])) {
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_SPOUSE;
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_PARTNER;
        }
        if (! empty($settings['forbid_grandparent_grandchild'])) {
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_GRANDPARENT;
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_GRANDCHILD;
        }
        if (! empty($settings['forbid_uncle_nephew'])) {
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_UNCLE_AUNT;
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_NEPHEW_NIECE;
        }
        if (! empty($settings['forbid_cousins'])) {
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_COUSIN;
        }

        $forbiddenRelationshipTypes = array_values(array_unique($forbiddenRelationshipTypes));

        /** @var array<int, array<int, bool>> $matrix */
        $matrix = [];
        /** @var array<int, array<int, string>> $reasons */
        $reasons = [];

        foreach ($memberIds as $giverId) {
            $matrix[$giverId] = [];
            $reasons[$giverId] = [];

            foreach ($memberIds as $receiverId) {
                if ($giverId === $receiverId) {
                    $matrix[$giverId][$receiverId] = false;
                    $reasons[$giverId][$receiverId] = 'auto_asignacion_prohibida';

                    continue;
                }

                if (
                    $forbiddenRelationshipTypes !== []
                    && $this->relationshipResolver->areRelatedAs(
                        $event->family_id,
                        $giverId,
                        $receiverId,
                        $forbiddenRelationshipTypes
                    )
                ) {
                    $matrix[$giverId][$receiverId] = false;
                    $reasons[$giverId][$receiverId] = 'restriccion_parentesco_familiar';
                } else {
                    $matrix[$giverId][$receiverId] = true;
                }
            }
        }

        // Apply custom pair restrictions (is_exception = false)
        foreach ($activeRestrictions as $restriction) {
            if ($restriction->is_exception || $restriction->giver_member_id === null || $restriction->receiver_member_id === null) {
                continue;
            }

            $gId = (int) $restriction->giver_member_id;
            $rId = (int) $restriction->receiver_member_id;

            if (isset($matrix[$gId][$rId])) {
                $matrix[$gId][$rId] = false;
                $reasons[$gId][$rId] = $restriction->reason ?: 'restriccion_par_personalizado';
            }

            if ($restriction->is_bidirectional && isset($matrix[$rId][$gId])) {
                $matrix[$rId][$gId] = false;
                $reasons[$rId][$gId] = $restriction->reason ?: 'restriccion_par_personalizado';
            }
        }

        // Apply authorized exceptions (is_exception = true), never allowing self-assignment
        foreach ($activeRestrictions as $restriction) {
            if (! $restriction->is_exception || $restriction->giver_member_id === null || $restriction->receiver_member_id === null) {
                continue;
            }

            $gId = (int) $restriction->giver_member_id;
            $rId = (int) $restriction->receiver_member_id;

            if ($gId !== $rId && isset($matrix[$gId][$rId])) {
                $matrix[$gId][$rId] = true;
                unset($reasons[$gId][$rId]);
            }

            if ($restriction->is_bidirectional && $gId !== $rId && isset($matrix[$rId][$gId])) {
                $matrix[$rId][$gId] = true;
                unset($reasons[$rId][$gId]);
            }
        }

        return [
            'matrix' => $matrix,
            'reasons' => $reasons,
        ];
    }

    /**
     * Compute the Maximum Bipartite Matching using Kuhn's Augmenting Path Algorithm.
     *
     * @param  array<int, int>  $memberIds
     * @param  array<int, array<int, bool>>  $matrix
     * @return array{
     *     size: int,
     *     receiver_to_giver: array<int, int>,
     *     giver_to_receiver: array<int, int>,
     *     unmatched_givers: array<int, int>
     * }
     */
    public function computeMaxBipartiteMatching(array $memberIds, array $matrix): array
    {
        /** @var array<int, int> $receiverToGiver */
        $receiverToGiver = [];
        /** @var array<int, int> $giverToReceiver */
        $giverToReceiver = [];
        $size = 0;

        foreach ($memberIds as $giverId) {
            /** @var array<int, bool> $visitedReceivers */
            $visitedReceivers = [];
            if ($this->tryKuhnAugment($giverId, $memberIds, $matrix, $visitedReceivers, $receiverToGiver)) {
                $size++;
            }
        }

        foreach ($receiverToGiver as $receiverId => $giverId) {
            $giverToReceiver[$giverId] = $receiverId;
        }

        $unmatchedGivers = [];
        foreach ($memberIds as $giverId) {
            if (! isset($giverToReceiver[$giverId])) {
                $unmatchedGivers[] = $giverId;
            }
        }

        return [
            'size' => $size,
            'receiver_to_giver' => $receiverToGiver,
            'giver_to_receiver' => $giverToReceiver,
            'unmatched_givers' => $unmatchedGivers,
        ];
    }

    /**
     * Check whether a partial assignment of givers to receivers can still be extended
     * to a full bijection of size N (used as lookahead pruning during backtracking).
     *
     * @param  array<int, int>  $unassignedGivers
     * @param  array<int, int>  $availableReceivers
     * @param  array<int, array<int, bool>>  $matrix
     */
    public function canCompletePartialAssignment(
        array $unassignedGivers,
        array $availableReceivers,
        array $matrix,
    ): bool {
        if ($unassignedGivers === []) {
            return true;
        }

        if (count($unassignedGivers) !== count($availableReceivers)) {
            return false;
        }

        /** @var array<int, int> $receiverToGiver */
        $receiverToGiver = [];

        foreach ($unassignedGivers as $giverId) {
            /** @var array<int, bool> $visitedReceivers */
            $visitedReceivers = [];
            if (! $this->tryKuhnAugment($giverId, $availableReceivers, $matrix, $visitedReceivers, $receiverToGiver)) {
                return false;
            }
        }

        return true;
    }

    /**
     * DFS step for Kuhn's maximum bipartite matching algorithm.
     *
     * @param  array<int, int>  $candidateReceivers
     * @param  array<int, array<int, bool>>  $matrix
     * @param  array<int, bool>  $visitedReceivers
     * @param  array<int, int>  $receiverToGiver
     */
    protected function tryKuhnAugment(
        int $giverId,
        array $candidateReceivers,
        array $matrix,
        array &$visitedReceivers,
        array &$receiverToGiver,
    ): bool {
        foreach ($candidateReceivers as $receiverId) {
            if (empty($matrix[$giverId][$receiverId]) || isset($visitedReceivers[$receiverId])) {
                continue;
            }

            $visitedReceivers[$receiverId] = true;

            if (
                ! isset($receiverToGiver[$receiverId])
                || $this->tryKuhnAugment($receiverToGiver[$receiverId], $candidateReceivers, $matrix, $visitedReceivers, $receiverToGiver)
            ) {
                $receiverToGiver[$receiverId] = $giverId;

                return true;
            }
        }

        return false;
    }
}
