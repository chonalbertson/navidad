<?php

namespace App\Services;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FamilyRelationship;

class RelationshipResolverService
{
    public function __construct(
        protected RelationshipService $relationshipService,
    ) {}

    /**
     * Analyze direct verified relationships in a family and resolve derived and ambiguous relationships.
     * Distinguishes direct links from inferred links and requests admin confirmation when ambiguous.
     *
     * @return array{
     *     direct: array<int, array<string, mixed>>,
     *     inferred: array<int, array<string, mixed>>,
     *     ambiguous: array<int, array<string, mixed>>
     * }
     */
    public function resolveFamilyRelationships(Family $family, bool $persistDerived = false): array
    {
        $members = FamilyMember::query()
            ->where('family_id', $family->id)
            ->get()
            ->keyBy('id');

        $existingRelationships = FamilyRelationship::query()
            ->where('family_id', $family->id)
            ->get();

        $directList = [];
        $existingMap = [];
        /** @var array<string, array<int, string>> $existingTypesByPair */
        $existingTypesByPair = [];

        /** @var array<int, array<int, true>> $parentsOf */
        $parentsOf = [];
        /** @var array<int, array<int, true>> $childrenOf */
        $childrenOf = [];
        /** @var array<int, array<int, true>> $siblingsOf */
        $siblingsOf = [];
        /** @var array<int, array<int, string>> $spousesOf */
        $spousesOf = [];

        foreach ($existingRelationships as $rel) {
            $mId = (int) $rel->member_id;
            $rId = (int) $rel->related_member_id;
            $type = $rel->relationship_type;

            $existingMap["{$mId}:{$rId}:{$type}"] = $rel;
            $existingTypesByPair["{$mId}:{$rId}"][] = $type;

            if ($rel->is_direct) {
                $directList[] = [
                    'id' => $rel->id,
                    'member_id' => $mId,
                    'member_name' => $members->get($mId)?->full_name,
                    'related_member_id' => $rId,
                    'related_member_name' => $members->get($rId)?->full_name,
                    'relationship_type' => $type,
                    'label' => $this->relationshipService->getRelationshipLabel($type, $members->get($mId)?->gender),
                    'is_direct' => true,
                    'is_verified' => (bool) $rel->is_verified,
                ];
            }

            if (! $rel->is_verified) {
                continue;
            }

            if ($type === RelationshipService::TYPE_PARENT) {
                $childrenOf[$mId][$rId] = true;
                $parentsOf[$rId][$mId] = true;
            } elseif ($type === RelationshipService::TYPE_CHILD) {
                $parentsOf[$mId][$rId] = true;
                $childrenOf[$rId][$mId] = true;
            } elseif ($type === RelationshipService::TYPE_SIBLING) {
                $siblingsOf[$mId][$rId] = true;
                $siblingsOf[$rId][$mId] = true;
            } elseif (in_array($type, [RelationshipService::TYPE_SPOUSE, RelationshipService::TYPE_PARTNER], true)) {
                $spousesOf[$mId][$rId] = $type;
                $spousesOf[$rId][$mId] = $type;
            }
        }

        $inferred = [];
        $ambiguous = [];
        $seenInferred = [];
        $seenAmbiguous = [];
        /** @var array<string, array<int, string>> $inferredTypesByPair */
        $inferredTypesByPair = [];

        $hasIncompatibleType = function (int $fromId, int $toId, string $candidateType) use (
            $existingTypesByPair,
            &$inferredTypesByPair,
        ): bool {
            $forwardPair = "{$fromId}:{$toId}";
            foreach ($existingTypesByPair[$forwardPair] ?? [] as $existingType) {
                if ($this->relationshipService->areTypesIncompatible($existingType, $candidateType)) {
                    return true;
                }
            }

            foreach ($inferredTypesByPair[$forwardPair] ?? [] as $inferredType) {
                if ($this->relationshipService->areTypesIncompatible($inferredType, $candidateType)) {
                    return true;
                }
            }

            $reciprocalType = $this->relationshipService->getReciprocalType($candidateType);
            $reversePair = "{$toId}:{$fromId}";

            foreach ($existingTypesByPair[$reversePair] ?? [] as $existingType) {
                if ($this->relationshipService->areTypesIncompatible($existingType, $reciprocalType)) {
                    return true;
                }
            }

            foreach ($inferredTypesByPair[$reversePair] ?? [] as $inferredType) {
                if ($this->relationshipService->areTypesIncompatible($inferredType, $reciprocalType)) {
                    return true;
                }
            }

            return false;
        };

        $addInferredPair = function (int $fromId, int $toId, string $type, string $reason) use (
            &$inferred,
            &$seenInferred,
            &$inferredTypesByPair,
            $hasIncompatibleType,
            $existingMap,
            $members,
            $family,
            $persistDerived,
        ): void {
            if ($fromId === $toId) {
                return;
            }

            $key = "{$fromId}:{$toId}:{$type}";
            if (isset($seenInferred[$key])) {
                return;
            }

            if (isset($existingMap[$key]) && $existingMap[$key]->is_direct) {
                return;
            }

            if ($hasIncompatibleType($fromId, $toId, $type)) {
                return;
            }

            $seenInferred[$key] = true;
            $inferredTypesByPair["{$fromId}:{$toId}"][] = $type;
            $fromMember = $members->get($fromId);
            $toMember = $members->get($toId);

            if ($persistDerived && $fromMember !== null && $toMember !== null && ! isset($existingMap[$key])) {
                $this->relationshipService->createBidirectionalRelationship(
                    family: $family,
                    member: $fromMember,
                    relatedMember: $toMember,
                    relationshipType: $type,
                    isDirect: false,
                    isVerified: true,
                    notes: $reason,
                );
            }

            $inferred[] = [
                'member_id' => $fromId,
                'member_name' => $fromMember?->full_name,
                'related_member_id' => $toId,
                'related_member_name' => $toMember?->full_name,
                'relationship_type' => $type,
                'label' => $this->relationshipService->getRelationshipLabel($type, $fromMember?->gender),
                'is_direct' => false,
                'is_verified' => true,
                'reason' => $reason,
            ];
        };

        $addAmbiguousSuggestion = function (int $fromId, int $toId, string $suggestedType, string $reason) use (
            &$ambiguous,
            &$seenAmbiguous,
            $existingMap,
            $members,
        ): void {
            if ($fromId === $toId) {
                return;
            }

            $pairKey = min($fromId, $toId).':'.max($fromId, $toId).':'.$suggestedType;
            if (isset($seenAmbiguous[$pairKey]) || isset($existingMap["{$fromId}:{$toId}:{$suggestedType}"])) {
                return;
            }

            $seenAmbiguous[$pairKey] = true;
            $fromMember = $members->get($fromId);
            $toMember = $members->get($toId);

            $ambiguous[] = [
                'member_id' => $fromId,
                'member_name' => $fromMember?->full_name,
                'related_member_id' => $toId,
                'related_member_name' => $toMember?->full_name,
                'suggested_relationship_type' => $suggestedType,
                'label' => $this->relationshipService->getRelationshipLabel($suggestedType, $fromMember?->gender),
                'requires_confirmation' => true,
                'reason' => $reason,
            ];
        };

        // 1. Infer siblings from shared parents
        foreach ($childrenOf as $parentId => $childSet) {
            $childIds = array_keys($childSet);
            $count = count($childIds);
            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    $c1 = $childIds[$i];
                    $c2 = $childIds[$j];

                    $p1Set = array_keys($parentsOf[$c1] ?? []);
                    $p2Set = array_keys($parentsOf[$c2] ?? []);
                    $sharedParents = array_intersect($p1Set, $p2Set);
                    $diffParents1 = array_diff($p1Set, $p2Set);
                    $diffParents2 = array_diff($p2Set, $p1Set);

                    // If both children have a different second parent registered, flag as half-sibling ambiguity too
                    if ($diffParents1 !== [] && $diffParents2 !== []) {
                        $addAmbiguousSuggestion(
                            $c1,
                            $c2,
                            RelationshipService::TYPE_SIBLING,
                            'Comparten un progenitor pero registran segundos progenitores distintos (posibles medio hermanos).'
                        );
                    }

                    $siblingsOf[$c1][$c2] = true;
                    $siblingsOf[$c2][$c1] = true;

                    $parentName = $members->get($parentId)?->full_name ?? "#{$parentId}";
                    $reason = count($sharedParents) >= 2
                        ? 'Inferido por compartir ambos progenitores.'
                        : "Inferido por compartir progenitor ({$parentName}).";

                    $addInferredPair($c1, $c2, RelationshipService::TYPE_SIBLING, $reason);
                    $addInferredPair($c2, $c1, RelationshipService::TYPE_SIBLING, $reason);
                }
            }
        }

        // 2. Infer grandparents / grandchildren (parent of parent)
        foreach ($childrenOf as $grandparentId => $parentSet) {
            foreach (array_keys($parentSet) as $parentId) {
                $grandchildSet = $childrenOf[$parentId] ?? [];
                foreach (array_keys($grandchildSet) as $grandchildId) {
                    $viaName = $members->get($parentId)?->full_name ?? "#{$parentId}";
                    $addInferredPair(
                        $grandparentId,
                        $grandchildId,
                        RelationshipService::TYPE_GRANDPARENT,
                        "Inferido vía progenitor {$viaName}."
                    );
                    $addInferredPair(
                        $grandchildId,
                        $grandparentId,
                        RelationshipService::TYPE_GRANDCHILD,
                        "Inferido vía progenitor {$viaName}."
                    );
                }
            }
        }

        // 3. Infer uncles/aunts and nephews/nieces (sibling of parent)
        foreach ($parentsOf as $childId => $parentSet) {
            foreach (array_keys($parentSet) as $parentId) {
                $uncleSet = $siblingsOf[$parentId] ?? [];
                foreach (array_keys($uncleSet) as $uncleId) {
                    if ($uncleId === $childId || isset($parentsOf[$childId][$uncleId])) {
                        continue;
                    }

                    $viaName = $members->get($parentId)?->full_name ?? "#{$parentId}";
                    $addInferredPair(
                        $uncleId,
                        $childId,
                        RelationshipService::TYPE_UNCLE_AUNT,
                        "Inferido por ser hermano(a) de {$viaName}."
                    );
                    $addInferredPair(
                        $childId,
                        $uncleId,
                        RelationshipService::TYPE_NEPHEW_NIECE,
                        "Inferido por ser hijo(a) de {$viaName}."
                    );

                    // Spouse/partner of uncle/aunt is ambiguous (political uncle/aunt)
                    foreach (array_keys($spousesOf[$uncleId] ?? []) as $uncleSpouseId) {
                        if ($uncleSpouseId !== $childId && ! isset($parentsOf[$childId][$uncleSpouseId])) {
                            $uncleName = $members->get($uncleId)?->full_name ?? "#{$uncleId}";
                            $addAmbiguousSuggestion(
                                $uncleSpouseId,
                                $childId,
                                RelationshipService::TYPE_UNCLE_AUNT,
                                "Pareja/cónyuge de {$uncleName}; confirmar si debe registrarse como tío(a) de este integrante."
                            );
                        }
                    }
                }
            }
        }

        // 4. Infer cousins (children of siblings)
        foreach ($siblingsOf as $parentAId => $siblingParentSet) {
            $childrenA = array_keys($childrenOf[$parentAId] ?? []);
            foreach (array_keys($siblingParentSet) as $parentBId) {
                if ($parentAId >= $parentBId) {
                    continue;
                }

                $childrenB = array_keys($childrenOf[$parentBId] ?? []);
                foreach ($childrenA as $cousinAId) {
                    foreach ($childrenB as $cousinBId) {
                        if ($cousinAId === $cousinBId || isset($siblingsOf[$cousinAId][$cousinBId])) {
                            continue;
                        }

                        $reason = 'Inferido por ser hijos de hermanos.';
                        $addInferredPair($cousinAId, $cousinBId, RelationshipService::TYPE_COUSIN, $reason);
                        $addInferredPair($cousinBId, $cousinAId, RelationshipService::TYPE_COUSIN, $reason);
                    }
                }
            }
        }

        // 5. Check spouse/partner of a parent who is not yet linked as parent of the child (ambiguous step-parent / unlinked parent)
        foreach ($parentsOf as $childId => $parentSet) {
            foreach (array_keys($parentSet) as $parentId) {
                foreach (array_keys($spousesOf[$parentId] ?? []) as $spouseId) {
                    if ($spouseId !== $childId && ! isset($parentsOf[$childId][$spouseId])) {
                        $parentName = $members->get($parentId)?->full_name ?? "#{$parentId}";
                        $addAmbiguousSuggestion(
                            $spouseId,
                            $childId,
                            RelationshipService::TYPE_PARENT,
                            "Es cónyuge/pareja de {$parentName}, pero no figura como progenitor directo. Confirmar si es padre/madre del integrante."
                        );
                    }
                }
            }
        }

        // 6. Infer parents-in-law and children-in-law (parent of spouse/partner)
        foreach ($spousesOf as $memberId => $spouseSet) {
            $memberName = $members->get($memberId)?->full_name ?? "#{$memberId}";
            $parentSet = $parentsOf[$memberId] ?? [];

            foreach (array_keys($spouseSet) as $spouseId) {
                $spouseName = $members->get($spouseId)?->full_name ?? "#{$spouseId}";

                foreach (array_keys($parentSet) as $parentId) {
                    if ($parentId === $spouseId || isset($parentsOf[$spouseId][$parentId])) {
                        continue;
                    }

                    $parentName = $members->get($parentId)?->full_name ?? "#{$parentId}";
                    $addInferredPair(
                        $parentId,
                        $spouseId,
                        RelationshipService::TYPE_PARENT_IN_LAW,
                        "Inferido por ser progenitor de {$memberName}, cónyuge/pareja de {$spouseName}."
                    );
                    $addInferredPair(
                        $spouseId,
                        $parentId,
                        RelationshipService::TYPE_CHILD_IN_LAW,
                        "Inferido por ser cónyuge/pareja de {$memberName}, hijo(a) de {$parentName}."
                    );
                }
            }
        }

        // 7. Infer siblings-in-law (cuñados y concuñados)
        foreach ($spousesOf as $memberId => $spouseSet) {
            $memberName = $members->get($memberId)?->full_name ?? "#{$memberId}";
            $siblingSet = $siblingsOf[$memberId] ?? [];

            foreach (array_keys($spouseSet) as $spouseId) {
                $spouseName = $members->get($spouseId)?->full_name ?? "#{$spouseId}";

                foreach (array_keys($siblingSet) as $siblingId) {
                    if ($siblingId === $spouseId || isset($spousesOf[$siblingId][$spouseId])) {
                        continue;
                    }

                    $siblingName = $members->get($siblingId)?->full_name ?? "#{$siblingId}";
                    $addInferredPair(
                        $spouseId,
                        $siblingId,
                        RelationshipService::TYPE_SIBLING_IN_LAW,
                        "Inferido por ser cónyuge/pareja de {$memberName}, hermano(a) de {$siblingName}."
                    );
                    $addInferredPair(
                        $siblingId,
                        $spouseId,
                        RelationshipService::TYPE_SIBLING_IN_LAW,
                        "Inferido por ser hermano(a) de {$memberName}, cónyuge/pareja de {$spouseName}."
                    );
                }
            }
        }

        foreach ($siblingsOf as $siblingAId => $siblingSet) {
            $spousesA = array_keys($spousesOf[$siblingAId] ?? []);
            if ($spousesA === []) {
                continue;
            }

            foreach (array_keys($siblingSet) as $siblingBId) {
                if ($siblingAId >= $siblingBId) {
                    continue;
                }

                $spousesB = array_keys($spousesOf[$siblingBId] ?? []);
                if ($spousesB === []) {
                    continue;
                }

                $nameA = $members->get($siblingAId)?->full_name ?? "#{$siblingAId}";
                $nameB = $members->get($siblingBId)?->full_name ?? "#{$siblingBId}";
                $reason = "Inferido por ser cónyuges/parejas de hermanos ({$nameA} y {$nameB}).";

                foreach ($spousesA as $spouse1Id) {
                    foreach ($spousesB as $spouse2Id) {
                        if (
                            $spouse1Id === $spouse2Id
                            || $spouse1Id === $siblingBId
                            || $spouse2Id === $siblingAId
                            || isset($spousesOf[$spouse1Id][$spouse2Id])
                        ) {
                            continue;
                        }

                        $addInferredPair($spouse1Id, $spouse2Id, RelationshipService::TYPE_SIBLING_IN_LAW, $reason);
                        $addInferredPair($spouse2Id, $spouse1Id, RelationshipService::TYPE_SIBLING_IN_LAW, $reason);
                    }
                }
            }
        }

        return [
            'direct' => $directList,
            'inferred' => $inferred,
            'ambiguous' => $ambiguous,
        ];
    }

    /**
     * Validate the verified relationship graph of a family for structural contradictions and unlinked active members.
     *
     * @return array{
     *     valid: bool,
     *     contradictions: array<int, string>,
     *     unlinked_members: array<int, array{id: int, name: string}>,
     *     warnings: array<int, string>
     * }
     */
    public function validateFamilyRelationshipGraph(Family $family): array
    {
        $members = FamilyMember::query()
            ->where('family_id', $family->id)
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        $verifiedRelationships = FamilyRelationship::query()
            ->where('family_id', $family->id)
            ->where('is_verified', true)
            ->get();

        $contradictions = [];
        $warnings = [];
        $unlinkedMembers = [];

        /** @var array<string, array<int, string>> $typesByPair */
        $typesByPair = [];
        /** @var array<int, array<int, true>> $parentEdges */
        $parentEdges = [];
        /** @var array<int, true> $linkedMemberIds */
        $linkedMemberIds = [];

        foreach ($verifiedRelationships as $relationship) {
            $memberId = (int) $relationship->member_id;
            $relatedMemberId = (int) $relationship->related_member_id;
            $type = (string) $relationship->relationship_type;

            $linkedMemberIds[$memberId] = true;
            $linkedMemberIds[$relatedMemberId] = true;

            if ($memberId === $relatedMemberId) {
                $memberName = $members->get($memberId)?->full_name ?? "#{$memberId}";
                $contradictions[] = "Auto-parentesco detectado: {$memberName} tiene una relación '{$type}' consigo mismo.";

                continue;
            }

            $typesByPair["{$memberId}:{$relatedMemberId}"][] = $type;

            if ($type === RelationshipService::TYPE_PARENT) {
                $parentEdges[$memberId][$relatedMemberId] = true;
            }
        }

        foreach ($typesByPair as $pairKey => $types) {
            $uniqueTypes = array_values(array_unique($types));
            $count = count($uniqueTypes);
            if ($count < 2) {
                continue;
            }

            [$memberId, $relatedMemberId] = array_map('intval', explode(':', $pairKey));
            $memberName = $members->get($memberId)?->full_name ?? "#{$memberId}";
            $relatedName = $members->get($relatedMemberId)?->full_name ?? "#{$relatedMemberId}";

            for ($i = 0; $i < $count; $i++) {
                for ($j = $i + 1; $j < $count; $j++) {
                    if ($this->relationshipService->areTypesIncompatible($uniqueTypes[$i], $uniqueTypes[$j])) {
                        $contradictions[] = "Contradicción entre {$memberName} y {$relatedName}: tipos incompatibles '{$uniqueTypes[$i]}' y '{$uniqueTypes[$j]}'.";
                    }
                }
            }
        }

        $reportedCyclePairs = [];
        foreach ($parentEdges as $parentId => $childrenSet) {
            foreach (array_keys($childrenSet) as $childId) {
                $pairKey = min($parentId, $childId).':'.max($parentId, $childId);
                if (isset($reportedCyclePairs[$pairKey])) {
                    continue;
                }

                if ($this->isReachable($parentEdges, $childId, $parentId)) {
                    $reportedCyclePairs[$pairKey] = true;
                    $parentName = $members->get($parentId)?->full_name ?? "#{$parentId}";
                    $childName = $members->get($childId)?->full_name ?? "#{$childId}";
                    $contradictions[] = "Ciclo jerárquico detectado entre {$parentName} y {$childName}: ambos figuran como ancestro y descendiente.";
                }
            }
        }

        foreach ($members as $member) {
            if ($member->status === 'active' && ! isset($linkedMemberIds[(int) $member->id])) {
                $unlinkedMembers[] = [
                    'id' => (int) $member->id,
                    'name' => $member->full_name,
                ];
            }
        }

        if ($unlinkedMembers !== []) {
            $names = implode(', ', array_map(static fn (array $item): string => $item['name'], $unlinkedMembers));
            $count = count($unlinkedMembers);
            $warnings[] = "Hay {$count} integrante(s) activo(s) sin relaciones verificadas en el árbol familiar: {$names}.";
        }

        $contradictions = array_values(array_unique($contradictions));

        return [
            'valid' => $contradictions === [],
            'contradictions' => $contradictions,
            'unlinked_members' => $unlinkedMembers,
            'warnings' => $warnings,
        ];
    }

    /**
     * Determine whether `$targetId` is reachable from `$startId` in a directed adjacency graph.
     *
     * @param  array<int, array<int, true>>  $adjacency
     */
    protected function isReachable(array $adjacency, int $startId, int $targetId): bool
    {
        $visited = [];
        $queue = [$startId];

        while ($queue !== []) {
            $current = array_shift($queue);

            if ($current === $targetId) {
                return true;
            }

            if (isset($visited[$current])) {
                continue;
            }

            $visited[$current] = true;

            foreach (array_keys($adjacency[$current] ?? []) as $nextId) {
                if (! isset($visited[$nextId])) {
                    $queue[] = $nextId;
                }
            }
        }

        return false;
    }

    /**
     * Confirm an administrator-approved suggested relationship and persist it bidirectionally.
     *
     * @return array{forward: FamilyRelationship, reverse: FamilyRelationship}
     */
    public function confirmSuggestedRelationship(
        Family $family,
        int $memberId,
        int $relatedMemberId,
        string $relationshipType,
    ): array {
        $member = FamilyMember::query()
            ->where('family_id', $family->id)
            ->findOrFail($memberId);

        $relatedMember = FamilyMember::query()
            ->where('family_id', $family->id)
            ->findOrFail($relatedMemberId);

        return $this->relationshipService->createBidirectionalRelationship(
            family: $family,
            member: $member,
            relatedMember: $relatedMember,
            relationshipType: $relationshipType,
            isDirect: false,
            isVerified: true,
            notes: 'Vínculo confirmado por el administrador.',
        );
    }

    /**
     * Determine whether two members of a family have any of the given relationship types,
     * checking both stored verified rows AND dynamically inferred kinship paths.
     *
     * @param  array<int, string>  $relationshipTypes
     */
    public function areRelatedAs(
        int $familyId,
        int $memberAId,
        int $memberBId,
        array $relationshipTypes,
    ): bool {
        if ($memberAId === $memberBId || $relationshipTypes === []) {
            return false;
        }

        $directHit = FamilyRelationship::query()
            ->where('family_id', $familyId)
            ->where('is_verified', true)
            ->where(function ($query) use ($memberAId, $memberBId, $relationshipTypes): void {
                $query->where(function ($q) use ($memberAId, $memberBId, $relationshipTypes): void {
                    $q->where('member_id', $memberAId)
                        ->where('related_member_id', $memberBId)
                        ->whereIn('relationship_type', $relationshipTypes);
                })->orWhere(function ($q) use ($memberAId, $memberBId, $relationshipTypes): void {
                    $q->where('member_id', $memberBId)
                        ->where('related_member_id', $memberAId)
                        ->whereIn('relationship_type', $relationshipTypes);
                });
            })
            ->exists();

        if ($directHit) {
            return true;
        }

        $family = Family::find($familyId);
        if ($family === null) {
            return false;
        }

        $resolved = $this->resolveFamilyRelationships($family, false);

        foreach ($resolved['inferred'] as $inferredRel) {
            $mId = (int) $inferredRel['member_id'];
            $rId = (int) $inferredRel['related_member_id'];
            $type = (string) $inferredRel['relationship_type'];

            if (
                (($mId === $memberAId && $rId === $memberBId) || ($mId === $memberBId && $rId === $memberAId))
                && in_array($type, $relationshipTypes, true)
            ) {
                return true;
            }
        }

        return false;
    }
}
