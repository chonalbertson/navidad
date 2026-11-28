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

        $addInferredPair = function (int $fromId, int $toId, string $type, string $reason) use (
            &$inferred,
            &$seenInferred,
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

            $seenInferred[$key] = true;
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

        return [
            'direct' => $directList,
            'inferred' => $inferred,
            'ambiguous' => $ambiguous,
        ];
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
