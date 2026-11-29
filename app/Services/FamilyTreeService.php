<?php

namespace App\Services;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FamilyRelationship;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class FamilyTreeService
{
    public function __construct(
        protected RelationshipService $relationshipService,
        protected RelationshipResolverService $relationshipResolverService,
        protected AuditService $auditService,
    ) {}

    /**
     * Build the complete interactive genealogical tree graph for a family.
     *
     * @return array{
     *     nodes: array<int, array<string, mixed>>,
     *     edges: array<int, array<string, mixed>>,
     *     generations: array<int, array<int, array<string, mixed>>>,
     *     stats: array<string, int>
     * }
     */
    public function getTreeGraph(Family $family): array
    {
        $members = FamilyMember::query()
            ->where('family_id', $family->id)
            ->orderBy('generation_level')
            ->orderBy('tree_position_x')
            ->orderBy('first_name')
            ->get();

        $relationships = FamilyRelationship::query()
            ->where('family_id', $family->id)
            ->with(['member', 'relatedMember'])
            ->get();

        $relationshipsByMember = $relationships->groupBy('member_id');

        $nodes = [];
        $generations = [];

        foreach ($members as $member) {
            $memberRels = $relationshipsByMember->get($member->id, collect());

            $relSummary = $memberRels->map(function (FamilyRelationship $rel): array {
                return [
                    'id' => $rel->id,
                    'related_member_id' => $rel->related_member_id,
                    'related_member_name' => $rel->relatedMember?->full_name,
                    'type' => $rel->relationship_type,
                    'label' => $this->relationshipService->getRelationshipLabel(
                        $rel->relationship_type,
                        $rel->relatedMember?->gender
                    ),
                    'is_direct' => (bool) $rel->is_direct,
                    'is_verified' => (bool) $rel->is_verified,
                ];
            })->values()->all();

            $node = [
                'id' => $member->id,
                'family_id' => $member->family_id,
                'full_name' => $member->full_name,
                'first_name' => $member->first_name,
                'last_name' => $member->last_name,
                'nickname' => $member->nickname,
                'gender' => $member->gender,
                'photo_path' => $member->photo_path,
                'photo_url' => $member->photo_path
                    ? route('media.member-photo', ['family' => $family->id, 'member' => $member->id], false)
                    : null,
                'birth_date' => $member->birth_date?->format('Y-m-d'),
                'email' => $member->email,
                'phone' => $member->phone,
                'bio' => $member->bio,
                'is_minor' => (bool) $member->is_minor,
                'guardian_member_id' => $member->guardian_member_id,
                'generation_level' => (int) $member->generation_level,
                'tree_position_x' => (int) $member->tree_position_x,
                'tree_position_y' => (int) $member->tree_position_y,
                'status' => $member->status,
                'relationships' => $relSummary,
            ];

            $nodes[] = $node;
            $generations[(int) $member->generation_level][] = $node;
        }

        ksort($generations);

        $edges = [];
        $seenUndirectedPairs = [];

        foreach ($relationships as $rel) {
            $mId = (int) $rel->member_id;
            $rId = (int) $rel->related_member_id;
            $type = $rel->relationship_type;

            if ($type === RelationshipService::TYPE_CHILD || $type === RelationshipService::TYPE_GRANDCHILD || $type === RelationshipService::TYPE_NEPHEW_NIECE) {
                continue;
            }

            if (in_array($type, [
                RelationshipService::TYPE_SPOUSE,
                RelationshipService::TYPE_PARTNER,
                RelationshipService::TYPE_SIBLING,
                RelationshipService::TYPE_COUSIN,
                RelationshipService::TYPE_OTHER,
            ], true)) {
                $pairKey = min($mId, $rId).':'.max($mId, $rId).':'.$type;
                if (isset($seenUndirectedPairs[$pairKey])) {
                    continue;
                }
                $seenUndirectedPairs[$pairKey] = true;
            }

            $edges[] = [
                'id' => $rel->id,
                'source' => $mId,
                'target' => $rId,
                'member_id' => $mId,
                'related_member_id' => $rId,
                'type' => $type,
                'label' => $this->relationshipService->getRelationshipLabel($type, $rel->member?->gender),
                'is_direct' => (bool) $rel->is_direct,
                'is_verified' => (bool) $rel->is_verified,
            ];
        }

        return [
            'nodes' => $nodes,
            'edges' => $edges,
            'generations' => $generations,
            'stats' => [
                'total_members' => count($nodes),
                'total_edges' => count($edges),
                'total_generations' => count($generations),
            ],
        ];
    }

    /**
     * Automatically compute generation levels and X/Y canvas coordinates for all family members.
     */
    public function autoLayoutTree(Family $family): void
    {
        $members = FamilyMember::query()
            ->where('family_id', $family->id)
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        if ($members->isEmpty()) {
            return;
        }

        $relationships = FamilyRelationship::query()
            ->where('family_id', $family->id)
            ->where('is_verified', true)
            ->get();

        /** @var array<int, array<int, true>> $childrenOf */
        $childrenOf = [];
        /** @var array<int, array<int, true>> $parentsOf */
        $parentsOf = [];
        /** @var array<int, array<int, true>> $spousesOf */
        $spousesOf = [];
        /** @var array<int, array<int, true>> $sameGenLinks */
        $sameGenLinks = [];

        foreach ($relationships as $rel) {
            $mId = (int) $rel->member_id;
            $rId = (int) $rel->related_member_id;
            $type = $rel->relationship_type;

            if (! $members->has($mId) || ! $members->has($rId)) {
                continue;
            }

            if ($type === RelationshipService::TYPE_PARENT) {
                $childrenOf[$mId][$rId] = true;
                $parentsOf[$rId][$mId] = true;
            } elseif ($type === RelationshipService::TYPE_CHILD) {
                $parentsOf[$mId][$rId] = true;
                $childrenOf[$rId][$mId] = true;
            } elseif (in_array($type, [RelationshipService::TYPE_SPOUSE, RelationshipService::TYPE_PARTNER], true)) {
                $spousesOf[$mId][$rId] = true;
                $spousesOf[$rId][$mId] = true;
                $sameGenLinks[$mId][$rId] = true;
                $sameGenLinks[$rId][$mId] = true;
            } elseif (in_array($type, [
                RelationshipService::TYPE_SIBLING,
                RelationshipService::TYPE_COUSIN,
            ], true)) {
                $sameGenLinks[$mId][$rId] = true;
                $sameGenLinks[$rId][$mId] = true;
            }
        }

        $levels = [];
        $roots = [];

        foreach ($members as $id => $member) {
            if (empty($parentsOf[$id])) {
                $roots[] = (int) $id;
                $levels[(int) $id] = 0;
            }
        }

        if ($roots === []) {
            $firstId = (int) $members->keys()->first();
            $roots[] = $firstId;
            $levels[$firstId] = 0;
        }

        // Relax parent -> child and same-generation constraints iteratively
        $maxIterations = max(10, $members->count() * 2);
        for ($iter = 0; $iter < $maxIterations; $iter++) {
            $changed = false;

            foreach ($childrenOf as $parentId => $childSet) {
                $parentLevel = $levels[$parentId] ?? 0;
                foreach (array_keys($childSet) as $childId) {
                    $targetLevel = $parentLevel + 1;
                    if (! isset($levels[$childId]) || $levels[$childId] < $targetLevel) {
                        $levels[$childId] = $targetLevel;
                        $changed = true;
                    }
                }
            }

            foreach ($sameGenLinks as $memberA => $peerSet) {
                foreach (array_keys($peerSet) as $memberB) {
                    $levelA = $levels[$memberA] ?? 0;
                    $levelB = $levels[$memberB] ?? 0;
                    $maxLevel = max($levelA, $levelB);
                    if ($levelA !== $maxLevel) {
                        $levels[$memberA] = $maxLevel;
                        $changed = true;
                    }
                    if ($levelB !== $maxLevel) {
                        $levels[$memberB] = $maxLevel;
                        $changed = true;
                    }
                }
            }

            if (! $changed) {
                break;
            }
        }

        foreach ($members->keys() as $id) {
            if (! isset($levels[(int) $id])) {
                $levels[(int) $id] = 0;
            }
        }

        $maxDepth = $levels !== [] ? max($levels) : 0;
        // Shift levels so that in a 3+ generation tree, grandparents = -1, parents = 0, children = 1
        $offset = $maxDepth >= 2 ? -1 : 0;

        $groupedByGeneration = [];
        foreach ($levels as $memberId => $depth) {
            $gen = $depth + $offset;
            $groupedByGeneration[$gen][] = $memberId;
        }

        ksort($groupedByGeneration);

        $cardWidth = 212;
        $partnerGap = 48;
        $siblingGap = 44;
        $verticalSpacing = 205;
        $baseY = 85;

        DB::transaction(function () use (
            $groupedByGeneration,
            $members,
            $childrenOf,
            $spousesOf,
            $cardWidth,
            $partnerGap,
            $siblingGap,
            $verticalSpacing,
            $baseY,
        ): void {
            /** @var array<int, int> $assignedX */
            $assignedX = [];
            /** @var array<int, int> $assignedGen */
            $assignedGen = [];
            foreach ($groupedByGeneration as $genLevel => $memberIds) {
                foreach ($memberIds as $mId) {
                    $assignedGen[$mId] = $genLevel;
                }
            }

            // Build couple/single units per generation
            /** @var array<int, string> $unitOf */
            $unitOf = [];
            /** @var array<string, array{id: string, gen: int, members: array<int, int>, width: int}> $units */
            $units = [];

            foreach ($groupedByGeneration as $genLevel => $memberIds) {
                $inGen = array_flip($memberIds);
                $visited = [];

                foreach ($memberIds as $memberId) {
                    if (isset($visited[$memberId])) {
                        continue;
                    }
                    $visited[$memberId] = true;

                    $partnerId = null;
                    foreach (array_keys($spousesOf[$memberId] ?? []) as $candidateId) {
                        if (isset($inGen[$candidateId]) && ! isset($visited[$candidateId])) {
                            $partnerId = $candidateId;
                            $visited[$candidateId] = true;
                            break;
                        }
                    }

                    $pair = $partnerId !== null ? [$memberId, $partnerId] : [$memberId];
                    $unitKey = 'u_'.implode('_', $pair);
                    $unitWidth = count($pair) > 1 ? ($cardWidth * 2 + $partnerGap) : $cardWidth;

                    $units[$unitKey] = [
                        'id' => $unitKey,
                        'gen' => $genLevel,
                        'members' => $pair,
                        'width' => $unitWidth,
                    ];

                    foreach ($pair as $mId) {
                        $unitOf[$mId] = $unitKey;
                    }
                }
            }

            // Build parent-unit -> child-units DAG (spanning trees for clean concept-map layout)
            /** @var array<string, array<int, string>> $unitChildren */
            $unitChildren = [];
            /** @var array<string, true> $hasParentUnit */
            $hasParentUnit = [];

            foreach ($units as $unitKey => $unit) {
                $childUnitsSeen = [];
                foreach ($unit['members'] as $mId) {
                    foreach (array_keys($childrenOf[$mId] ?? []) as $childId) {
                        $childUnitKey = $unitOf[$childId] ?? null;
                        if (
                            $childUnitKey !== null
                            && $childUnitKey !== $unitKey
                            && ! isset($childUnitsSeen[$childUnitKey])
                            && ! isset($hasParentUnit[$childUnitKey])
                            && $units[$childUnitKey]['gen'] > $unit['gen']
                        ) {
                            $childUnitsSeen[$childUnitKey] = true;
                            $hasParentUnit[$childUnitKey] = true;
                            $unitChildren[$unitKey][] = $childUnitKey;
                        }
                    }
                }
            }

            /** @var array<string, int> $subtreeWidths */
            $subtreeWidths = [];
            $computeSubtreeWidth = function (string $unitKey) use (&$computeSubtreeWidth, &$subtreeWidths, $units, $unitChildren, $siblingGap): int {
                if (isset($subtreeWidths[$unitKey])) {
                    return $subtreeWidths[$unitKey];
                }

                $children = $unitChildren[$unitKey] ?? [];
                if ($children === []) {
                    return $subtreeWidths[$unitKey] = $units[$unitKey]['width'];
                }

                $childrenTotal = 0;
                foreach ($children as $idx => $childKey) {
                    $childrenTotal += $computeSubtreeWidth($childKey);
                    if ($idx > 0) {
                        $childrenTotal += $siblingGap;
                    }
                }

                return $subtreeWidths[$unitKey] = max($units[$unitKey]['width'], $childrenTotal);
            };

            $rootUnits = [];
            foreach ($units as $unitKey => $unit) {
                if (! isset($hasParentUnit[$unitKey])) {
                    $rootUnits[] = $unitKey;
                    $computeSubtreeWidth($unitKey);
                }
            }

            $minGen = $groupedByGeneration !== [] ? min(array_keys($groupedByGeneration)) : 0;
            $genRowIndex = [];
            $idx = 0;
            foreach (array_keys($groupedByGeneration) as $g) {
                $genRowIndex[$g] = $idx++;
            }

            $placeSubtree = function (string $unitKey, int $leftX) use (
                &$placeSubtree,
                &$assignedX,
                $units,
                $unitChildren,
                $subtreeWidths,
                $cardWidth,
                $partnerGap,
                $siblingGap,
            ): void {
                $unit = $units[$unitKey];
                $subW = $subtreeWidths[$unitKey];
                $unitStartX = $leftX + (int) floor(($subW - $unit['width']) / 2);

                foreach ($unit['members'] as $mIdx => $mId) {
                    $assignedX[$mId] = $unitStartX + ($mIdx * ($cardWidth + $partnerGap));
                }

                $children = $unitChildren[$unitKey] ?? [];
                if ($children === []) {
                    return;
                }

                $childrenTotal = 0;
                foreach ($children as $cIdx => $childKey) {
                    $childrenTotal += $subtreeWidths[$childKey];
                    if ($cIdx > 0) {
                        $childrenTotal += $siblingGap;
                    }
                }

                $childCursor = $leftX + (int) floor(($subW - $childrenTotal) / 2);
                foreach ($children as $childKey) {
                    $placeSubtree($childKey, $childCursor);
                    $childCursor += $subtreeWidths[$childKey] + $siblingGap;
                }
            };

            $rootCursor = 80;
            foreach ($rootUnits as $rootKey) {
                $placeSubtree($rootKey, $rootCursor);
                $rootCursor += $subtreeWidths[$rootKey] + ($siblingGap * 2);
            }

            foreach ($assignedX as $mId => $x) {
                /** @var FamilyMember|null $member */
                $member = $members->get($mId);
                if ($member === null) {
                    continue;
                }

                $gen = $assignedGen[$mId] ?? $minGen;
                $rowIdx = $genRowIndex[$gen] ?? 0;
                $y = $baseY + ($rowIdx * $verticalSpacing);

                $member->update([
                    'generation_level' => $gen,
                    'tree_position_x' => $x,
                    'tree_position_y' => $y,
                ]);
            }
        });
    }

    /**
     * Update the visual position of a single family member node in the tree.
     */
    public function updateNodePosition(
        Family $family,
        FamilyMember $member,
        int $x,
        int $y,
        ?int $generationLevel = null,
    ): FamilyMember {
        if ($member->family_id !== $family->id) {
            throw new InvalidArgumentException('El integrante no pertenece a la familia activa.');
        }

        $payload = [
            'tree_position_x' => $x,
            'tree_position_y' => $y,
        ];

        if ($generationLevel !== null) {
            $payload['generation_level'] = $generationLevel;
        }

        $member->update($payload);

        return $member->refresh();
    }

    /**
     * Create a new family member and optionally link them to an existing family member.
     *
     * @param  array<string, mixed>  $memberData
     */
    public function addMemberWithRelationship(
        Family $family,
        array $memberData,
        ?int $relatedMemberId = null,
        ?string $relationshipType = null,
    ): FamilyMember {
        return DB::transaction(function () use ($family, $memberData, $relatedMemberId, $relationshipType): FamilyMember {
            if (! empty($memberData['guardian_member_id'])) {
                $guardianExists = FamilyMember::query()
                    ->where('family_id', $family->id)
                    ->whereKey($memberData['guardian_member_id'])
                    ->exists();

                if (! $guardianExists) {
                    throw new InvalidArgumentException('El tutor seleccionado no pertenece a esta familia.');
                }
            }

            $member = FamilyMember::create([
                'family_id' => $family->id,
                'first_name' => $memberData['first_name'],
                'last_name' => $memberData['last_name'],
                'nickname' => $memberData['nickname'] ?? null,
                'gender' => $memberData['gender'] ?? null,
                'photo_path' => $memberData['photo_path'] ?? null,
                'birth_date' => $memberData['birth_date'] ?? null,
                'email' => $memberData['email'] ?? null,
                'phone' => $memberData['phone'] ?? null,
                'bio' => $memberData['bio'] ?? null,
                'is_minor' => (bool) ($memberData['is_minor'] ?? false),
                'guardian_member_id' => $memberData['guardian_member_id'] ?? null,
                'generation_level' => (int) ($memberData['generation_level'] ?? 0),
                'tree_position_x' => (int) ($memberData['tree_position_x'] ?? 100),
                'tree_position_y' => (int) ($memberData['tree_position_y'] ?? 100),
                'status' => $memberData['status'] ?? 'active',
            ]);

            if ($relatedMemberId !== null && $relationshipType !== null) {
                $relatedMember = FamilyMember::query()
                    ->where('family_id', $family->id)
                    ->findOrFail($relatedMemberId);

                $this->relationshipService->createBidirectionalRelationship(
                    family: $family,
                    member: $member,
                    relatedMember: $relatedMember,
                    relationshipType: $relationshipType,
                    isDirect: true,
                    isVerified: true,
                );
            }

            $this->auditService->log(
                action: 'family_member.created',
                auditable: $member,
                newValues: $member->toArray(),
                familyId: $family->id,
            );

            return $member;
        });
    }
}
