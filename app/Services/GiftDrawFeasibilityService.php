<?php

namespace App\Services;

use App\Models\Draw;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\EventRestriction;
use App\Models\FamilyMember;
use Illuminate\Support\Collection;

class GiftDrawFeasibilityService
{
    /**
     * @var array<string, bool>
     */
    protected const DEFAULT_RESTRICTION_SETTINGS = [
        'forbid_parent_child' => true,
        'forbid_spouses' => true,
        'forbid_siblings' => true,
        'forbid_grandparent_grandchild' => true,
        'forbid_uncle_nephew' => true,
        'forbid_in_laws' => true,
        'forbid_cousins' => false,
        'forbid_repeat_previous_year' => true,
    ];

    /**
     * @var array<string, string>
     */
    protected const RULE_SETTING_MAP = [
        'parent_child' => 'forbid_parent_child',
        'siblings' => 'forbid_siblings',
        'spouses' => 'forbid_spouses',
        'grandparent_grandchild' => 'forbid_grandparent_grandchild',
        'uncle_nephew' => 'forbid_uncle_nephew',
        'in_laws' => 'forbid_in_laws',
        'cousins' => 'forbid_cousins',
        'repeat_previous_year' => 'forbid_repeat_previous_year',
    ];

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
     *     warnings: array<int, string>,
     *     graph_validation: array{
     *         valid: bool,
     *         contradictions: array<int, string>,
     *         unlinked_members: array<int, array{id: int, name: string}>,
     *         warnings: array<int, string>
     *     },
     *     repeat_previous_year_relaxed: bool,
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

        $graphValidation = $event->family !== null
            ? $this->relationshipResolver->validateFamilyRelationshipGraph($event->family)
            : [
                'valid' => true,
                'contradictions' => [],
                'unlinked_members' => [],
                'warnings' => [],
            ];

        $warnings = [];
        $contradictionConflicts = [];
        $contradictionRecommendations = [];

        foreach ($graphValidation['contradictions'] as $contradiction) {
            $contradictionConflicts[] = [
                'type' => 'relationship_contradiction',
                'message' => $contradiction,
            ];
        }

        if ($graphValidation['contradictions'] !== []) {
            $contradictionRecommendations[] = 'Revise y corrija las contradicciones detectadas en Relaciones Familiares antes de ejecutar el sorteo.';
        }

        if ($memberIds !== [] && $graphValidation['unlinked_members'] !== []) {
            $memberIdSet = array_flip($memberIds);
            $unlinkedConfirmed = array_values(array_filter(
                $graphValidation['unlinked_members'],
                static fn (array $item): bool => isset($memberIdSet[(int) $item['id']])
            ));

            if ($unlinkedConfirmed !== []) {
                $names = implode(', ', array_map(static fn (array $item): string => $item['name'], $unlinkedConfirmed));
                $unlinkedCount = count($unlinkedConfirmed);
                $warnings[] = "Hay {$unlinkedCount} participante(s) confirmado(s) sin relaciones familiares verificadas ({$names}); el sorteo continuará sin restricciones de parentesco para ellos.";
            }
        }

        $effectiveRestrictions = $this->resolveEffectiveRestrictionSettings($event);
        $activeRulesCount = $effectiveRestrictions['active_rules_count'];
        $activeDraw = $event->activeDraw()->first();
        $unassignedParticipantsCount = $activeDraw !== null
            ? max(0, $count - $activeDraw->assignments()->count())
            : $count;

        if ($count < 2) {
            $conflicts = array_merge(
                $contradictionConflicts,
                [
                    [
                        'type' => 'insufficient_participants',
                        'message' => 'Se requieren al menos 2 participantes confirmados para realizar el sorteo.',
                    ],
                ]
            );
            $recommendations = array_values(array_unique(array_merge(
                $contradictionRecommendations,
                ['Agregue y confirme al menos 2 participantes en el evento antes de ejecutar el sorteo.']
            )));

            return [
                'feasible' => false,
                'participants_count' => $count,
                'member_ids' => $memberIds,
                'matrix' => [],
                'conflicts' => $conflicts,
                'recommendations' => $recommendations,
                'warnings' => $warnings,
                'graph_validation' => $graphValidation,
                'repeat_previous_year_relaxed' => false,
                'stats' => [
                    'participants_count' => $count,
                    'total_possible_pairs' => 0,
                    'allowed_pairs' => 0,
                    'blocked_pairs' => 0,
                    'max_matching_size' => 0,
                    'density' => 0.0,
                    'active_rules_count' => $activeRulesCount,
                    'unassigned_participants_count' => $unassignedParticipantsCount,
                ],
            ];
        }

        $matrixBuild = $this->buildCompatibilityMatrix($event, $memberIds, true);
        $evaluation = $this->evaluateCompatibilityMatrix(
            $memberIds,
            $membersById,
            $matrixBuild['matrix'],
            $matrixBuild['reasons']
        );

        $repeatPreviousYearRelaxed = false;

        if (
            ! $evaluation['graph_feasible']
            && ! empty($matrixBuild['settings']['forbid_repeat_previous_year'])
            && $matrixBuild['repeat_previous_year_blocked_count'] > 0
        ) {
            $relaxedBuild = $this->buildCompatibilityMatrix($event, $memberIds, false);
            $relaxedEvaluation = $this->evaluateCompatibilityMatrix(
                $memberIds,
                $membersById,
                $relaxedBuild['matrix'],
                $relaxedBuild['reasons']
            );

            if ($relaxedEvaluation['graph_feasible']) {
                $matrixBuild = $relaxedBuild;
                $evaluation = $relaxedEvaluation;
                $repeatPreviousYearRelaxed = true;
                $warnings[] = 'No existe una combinación válida manteniendo la regla de no repetir destinatario del año anterior; se relajó automáticamente esa regla conservando todas las restricciones familiares.';
            }
        }

        $conflicts = array_merge($contradictionConflicts, $evaluation['conflicts']);
        $recommendations = array_values(array_unique(array_merge(
            $contradictionRecommendations,
            $evaluation['recommendations']
        )));
        $feasible = $evaluation['graph_feasible'] && $contradictionConflicts === [];
        $totalPossibleOffDiagonal = $count * ($count - 1);

        return [
            'feasible' => $feasible,
            'participants_count' => $count,
            'member_ids' => $memberIds,
            'matrix' => $matrixBuild['matrix'],
            'conflicts' => $conflicts,
            'recommendations' => $recommendations,
            'warnings' => $warnings,
            'graph_validation' => $graphValidation,
            'repeat_previous_year_relaxed' => $repeatPreviousYearRelaxed,
            'stats' => [
                'participants_count' => $count,
                'total_possible_pairs' => $totalPossibleOffDiagonal,
                'allowed_pairs' => $evaluation['allowed_pairs'],
                'blocked_pairs' => $totalPossibleOffDiagonal - $evaluation['allowed_pairs'],
                'max_matching_size' => $evaluation['max_matching_size'],
                'density' => $totalPossibleOffDiagonal > 0
                    ? round($evaluation['allowed_pairs'] / $totalPossibleOffDiagonal, 4)
                    : 0.0,
                'out_degrees' => $evaluation['out_degrees'],
                'in_degrees' => $evaluation['in_degrees'],
                'active_rules_count' => $activeRulesCount,
                'unassigned_participants_count' => $unassignedParticipantsCount,
            ],
        ];
    }

    /**
     * Build the compatibility matrix and reasons map for the given confirmed member IDs.
     *
     * @param  array<int, int>|null  $memberIds
     * @return array{
     *     matrix: array<int, array<int, bool>>,
     *     reasons: array<int, array<int, string>>,
     *     settings: array<string, bool>,
     *     repeat_previous_year_blocked_count: int
     * }
     */
    public function buildCompatibilityMatrix(
        Event $event,
        ?array $memberIds = null,
        bool $applyRepeatPreviousYear = true,
    ): array {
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

        $effective = $this->resolveEffectiveRestrictionSettings($event);
        $settings = $effective['settings'];
        $activeRestrictions = $effective['active_restrictions'];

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
        if (! empty($settings['forbid_in_laws'])) {
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_PARENT_IN_LAW;
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_CHILD_IN_LAW;
            $forbiddenRelationshipTypes[] = RelationshipService::TYPE_SIBLING_IN_LAW;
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

        $repeatPreviousYearBlockedCount = 0;

        if ($applyRepeatPreviousYear && ! empty($settings['forbid_repeat_previous_year'])) {
            $previousDraw = Draw::query()
                ->select('draws.*')
                ->join('events', 'events.id', '=', 'draws.event_id')
                ->where('draws.family_id', $event->family_id)
                ->where('draws.event_id', '!=', $event->id)
                ->whereNull('events.deleted_at')
                ->where('draws.status', 'completed')
                ->orderByDesc('events.celebration_date')
                ->orderByDesc('draws.executed_at')
                ->orderByDesc('draws.id')
                ->with('assignments:id,draw_id,giver_member_id,receiver_member_id')
                ->first();

            if ($previousDraw !== null) {
                foreach ($previousDraw->assignments as $assignment) {
                    $gId = (int) $assignment->giver_member_id;
                    $rId = (int) $assignment->receiver_member_id;

                    if (isset($matrix[$gId][$rId]) && $matrix[$gId][$rId]) {
                        $matrix[$gId][$rId] = false;
                        $reasons[$gId][$rId] = 'restriccion_no_repetir_ano_anterior';
                        $repeatPreviousYearBlockedCount++;
                    }
                }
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
            'settings' => $settings,
            'repeat_previous_year_blocked_count' => $repeatPreviousYearBlockedCount,
        ];
    }

    /**
     * Resolve effective restriction toggles, active restriction records, and total active rules count.
     *
     * @return array{
     *     settings: array<string, bool>,
     *     active_restrictions: Collection<int, EventRestriction>,
     *     active_rules_count: int
     * }
     */
    protected function resolveEffectiveRestrictionSettings(Event $event): array
    {
        $rawSettings = is_array($event->restriction_settings) ? $event->restriction_settings : [];
        $settings = array_merge(
            self::DEFAULT_RESTRICTION_SETTINGS,
            array_map(static fn ($value): bool => (bool) $value, $rawSettings)
        );

        $activeRestrictions = EventRestriction::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->where('is_active', true)
            ->get();

        $activeCustomPairsCount = 0;

        foreach ($activeRestrictions as $restriction) {
            if (
                ! $restriction->is_exception
                && $restriction->giver_member_id === null
                && $restriction->receiver_member_id === null
                && isset(self::RULE_SETTING_MAP[$restriction->rule_type])
            ) {
                $settings[self::RULE_SETTING_MAP[$restriction->rule_type]] = true;
            } elseif (
                ! $restriction->is_exception
                && $restriction->giver_member_id !== null
                && $restriction->receiver_member_id !== null
            ) {
                $activeCustomPairsCount++;
            }
        }

        $enabledTogglesCount = 0;
        foreach (array_keys(self::DEFAULT_RESTRICTION_SETTINGS) as $settingKey) {
            if (! empty($settings[$settingKey])) {
                $enabledTogglesCount++;
            }
        }

        return [
            'settings' => $settings,
            'active_restrictions' => $activeRestrictions,
            'active_rules_count' => $enabledTogglesCount + $activeCustomPairsCount,
        ];
    }

    /**
     * Evaluate degree counts, conflicts, and Kuhn matching for a built compatibility matrix.
     *
     * @param  array<int, int>  $memberIds
     * @param  array<int, FamilyMember>  $membersById
     * @param  array<int, array<int, bool>>  $matrix
     * @param  array<int, array<int, string>>  $reasonsMap
     * @return array{
     *     graph_feasible: bool,
     *     conflicts: array<int, array<string, mixed>>,
     *     recommendations: array<int, string>,
     *     out_degrees: array<int, int>,
     *     in_degrees: array<int, int>,
     *     allowed_pairs: int,
     *     max_matching_size: int
     * }
     */
    protected function evaluateCompatibilityMatrix(
        array $memberIds,
        array $membersById,
        array $matrix,
        array $reasonsMap,
    ): array {
        $count = count($memberIds);
        $conflicts = [];
        $recommendations = [];

        $outDegree = [];
        $inDegree = [];
        $allowedPairs = 0;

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
            'graph_feasible' => ($maxMatchingSize === $count) && $conflicts === [],
            'conflicts' => $conflicts,
            'recommendations' => $recommendations,
            'out_degrees' => $outDegree,
            'in_degrees' => $inDegree,
            'allowed_pairs' => $allowedPairs,
            'max_matching_size' => $maxMatchingSize,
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
