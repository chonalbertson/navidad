<?php

namespace App\Services;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FamilyRelationship;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RelationshipService
{
    public const TYPE_PARENT = 'parent';

    public const TYPE_CHILD = 'child';

    public const TYPE_SPOUSE = 'spouse';

    public const TYPE_PARTNER = 'partner';

    public const TYPE_SIBLING = 'sibling';

    public const TYPE_GRANDPARENT = 'grandparent';

    public const TYPE_GRANDCHILD = 'grandchild';

    public const TYPE_UNCLE_AUNT = 'uncle_aunt';

    public const TYPE_NEPHEW_NIECE = 'nephew_niece';

    public const TYPE_COUSIN = 'cousin';

    public const TYPE_PARENT_IN_LAW = 'parent_in_law';

    public const TYPE_CHILD_IN_LAW = 'child_in_law';

    public const TYPE_SIBLING_IN_LAW = 'sibling_in_law';

    public const TYPE_OTHER = 'other';

    /**
     * All supported relationship types.
     *
     * @var array<int, string>
     */
    public const SUPPORTED_TYPES = [
        self::TYPE_PARENT,
        self::TYPE_CHILD,
        self::TYPE_SPOUSE,
        self::TYPE_PARTNER,
        self::TYPE_SIBLING,
        self::TYPE_GRANDPARENT,
        self::TYPE_GRANDCHILD,
        self::TYPE_UNCLE_AUNT,
        self::TYPE_NEPHEW_NIECE,
        self::TYPE_COUSIN,
        self::TYPE_PARENT_IN_LAW,
        self::TYPE_CHILD_IN_LAW,
        self::TYPE_SIBLING_IN_LAW,
        self::TYPE_OTHER,
    ];

    /**
     * Incompatible concurrent relationship types between the same two members (A -> B).
     *
     * @var array<string, array<int, string>>
     */
    protected const INCOMPATIBLE_MAP = [
        self::TYPE_PARENT => [
            self::TYPE_CHILD,
            self::TYPE_SIBLING,
            self::TYPE_SPOUSE,
            self::TYPE_PARTNER,
            self::TYPE_GRANDPARENT,
            self::TYPE_GRANDCHILD,
            self::TYPE_UNCLE_AUNT,
            self::TYPE_NEPHEW_NIECE,
            self::TYPE_COUSIN,
            self::TYPE_PARENT_IN_LAW,
            self::TYPE_CHILD_IN_LAW,
            self::TYPE_SIBLING_IN_LAW,
        ],
        self::TYPE_CHILD => [
            self::TYPE_PARENT,
            self::TYPE_SIBLING,
            self::TYPE_SPOUSE,
            self::TYPE_PARTNER,
            self::TYPE_GRANDPARENT,
            self::TYPE_GRANDCHILD,
            self::TYPE_UNCLE_AUNT,
            self::TYPE_NEPHEW_NIECE,
            self::TYPE_COUSIN,
            self::TYPE_PARENT_IN_LAW,
            self::TYPE_CHILD_IN_LAW,
            self::TYPE_SIBLING_IN_LAW,
        ],
        self::TYPE_SIBLING => [
            self::TYPE_PARENT,
            self::TYPE_CHILD,
            self::TYPE_SPOUSE,
            self::TYPE_PARTNER,
            self::TYPE_GRANDPARENT,
            self::TYPE_GRANDCHILD,
            self::TYPE_UNCLE_AUNT,
            self::TYPE_NEPHEW_NIECE,
            self::TYPE_COUSIN,
            self::TYPE_PARENT_IN_LAW,
            self::TYPE_CHILD_IN_LAW,
            self::TYPE_SIBLING_IN_LAW,
        ],
        self::TYPE_SPOUSE => [
            self::TYPE_PARENT,
            self::TYPE_CHILD,
            self::TYPE_SIBLING,
            self::TYPE_GRANDPARENT,
            self::TYPE_GRANDCHILD,
            self::TYPE_PARENT_IN_LAW,
            self::TYPE_CHILD_IN_LAW,
            self::TYPE_SIBLING_IN_LAW,
        ],
        self::TYPE_PARTNER => [
            self::TYPE_PARENT,
            self::TYPE_CHILD,
            self::TYPE_SIBLING,
            self::TYPE_GRANDPARENT,
            self::TYPE_GRANDCHILD,
            self::TYPE_PARENT_IN_LAW,
            self::TYPE_CHILD_IN_LAW,
            self::TYPE_SIBLING_IN_LAW,
        ],
        self::TYPE_GRANDPARENT => [
            self::TYPE_PARENT,
            self::TYPE_CHILD,
            self::TYPE_SIBLING,
            self::TYPE_SPOUSE,
            self::TYPE_PARTNER,
            self::TYPE_GRANDCHILD,
            self::TYPE_PARENT_IN_LAW,
            self::TYPE_CHILD_IN_LAW,
            self::TYPE_SIBLING_IN_LAW,
        ],
        self::TYPE_GRANDCHILD => [
            self::TYPE_PARENT,
            self::TYPE_CHILD,
            self::TYPE_SIBLING,
            self::TYPE_SPOUSE,
            self::TYPE_PARTNER,
            self::TYPE_GRANDPARENT,
            self::TYPE_PARENT_IN_LAW,
            self::TYPE_CHILD_IN_LAW,
            self::TYPE_SIBLING_IN_LAW,
        ],
        self::TYPE_UNCLE_AUNT => [
            self::TYPE_PARENT,
            self::TYPE_CHILD,
            self::TYPE_SIBLING,
            self::TYPE_NEPHEW_NIECE,
        ],
        self::TYPE_NEPHEW_NIECE => [
            self::TYPE_PARENT,
            self::TYPE_CHILD,
            self::TYPE_SIBLING,
            self::TYPE_UNCLE_AUNT,
        ],
        self::TYPE_COUSIN => [
            self::TYPE_PARENT,
            self::TYPE_CHILD,
            self::TYPE_SIBLING,
        ],
        self::TYPE_PARENT_IN_LAW => [
            self::TYPE_PARENT,
            self::TYPE_CHILD,
            self::TYPE_SIBLING,
            self::TYPE_SPOUSE,
            self::TYPE_PARTNER,
            self::TYPE_GRANDPARENT,
            self::TYPE_GRANDCHILD,
            self::TYPE_CHILD_IN_LAW,
            self::TYPE_SIBLING_IN_LAW,
        ],
        self::TYPE_CHILD_IN_LAW => [
            self::TYPE_PARENT,
            self::TYPE_CHILD,
            self::TYPE_SIBLING,
            self::TYPE_SPOUSE,
            self::TYPE_PARTNER,
            self::TYPE_GRANDPARENT,
            self::TYPE_GRANDCHILD,
            self::TYPE_PARENT_IN_LAW,
            self::TYPE_SIBLING_IN_LAW,
        ],
        self::TYPE_SIBLING_IN_LAW => [
            self::TYPE_PARENT,
            self::TYPE_CHILD,
            self::TYPE_SIBLING,
            self::TYPE_SPOUSE,
            self::TYPE_PARTNER,
            self::TYPE_GRANDPARENT,
            self::TYPE_GRANDCHILD,
            self::TYPE_PARENT_IN_LAW,
            self::TYPE_CHILD_IN_LAW,
        ],
    ];

    public function __construct(
        protected AuditService $auditService,
    ) {}

    /**
     * Return all supported relationship types with default Spanish labels.
     *
     * @return array<string, string>
     */
    public function getSupportedTypes(): array
    {
        return [
            self::TYPE_PARENT => 'Padre / Madre',
            self::TYPE_CHILD => 'Hijo / Hija',
            self::TYPE_SPOUSE => 'Esposo / Esposa',
            self::TYPE_PARTNER => 'Pareja',
            self::TYPE_SIBLING => 'Hermano / Hermana',
            self::TYPE_GRANDPARENT => 'Abuelo / Abuela',
            self::TYPE_GRANDCHILD => 'Nieto / Nieta',
            self::TYPE_UNCLE_AUNT => 'Tío / Tía',
            self::TYPE_NEPHEW_NIECE => 'Sobrino / Sobrina',
            self::TYPE_COUSIN => 'Primo / Prima',
            self::TYPE_PARENT_IN_LAW => 'Suegro / Suegra',
            self::TYPE_CHILD_IN_LAW => 'Yerno / Nuera',
            self::TYPE_SIBLING_IN_LAW => 'Cuñado / Cuñada',
            self::TYPE_OTHER => 'Otro familiar',
        ];
    }

    /**
     * Return a gender-aware Spanish label for a relationship type.
     */
    public function getRelationshipLabel(string $type, ?string $gender = null): string
    {
        $normalizedGender = strtolower((string) $gender);
        $isFemale = in_array($normalizedGender, ['female', 'f', 'femenino', 'mujer'], true);
        $isMale = in_array($normalizedGender, ['male', 'm', 'masculino', 'hombre'], true);

        return match ($type) {
            self::TYPE_PARENT => $isFemale ? 'Madre' : ($isMale ? 'Padre' : 'Padre / Madre'),
            self::TYPE_CHILD => $isFemale ? 'Hija' : ($isMale ? 'Hijo' : 'Hijo / Hija'),
            self::TYPE_SPOUSE => $isFemale ? 'Esposa' : ($isMale ? 'Esposo' : 'Esposo / Esposa'),
            self::TYPE_PARTNER => 'Pareja',
            self::TYPE_SIBLING => $isFemale ? 'Hermana' : ($isMale ? 'Hermano' : 'Hermano / Hermana'),
            self::TYPE_GRANDPARENT => $isFemale ? 'Abuela' : ($isMale ? 'Abuelo' : 'Abuelo / Abuela'),
            self::TYPE_GRANDCHILD => $isFemale ? 'Nieta' : ($isMale ? 'Nieto' : 'Nieto / Nieta'),
            self::TYPE_UNCLE_AUNT => $isFemale ? 'Tía' : ($isMale ? 'Tío' : 'Tío / Tía'),
            self::TYPE_NEPHEW_NIECE => $isFemale ? 'Sobrina' : ($isMale ? 'Sobrino' : 'Sobrino / Sobrina'),
            self::TYPE_COUSIN => $isFemale ? 'Prima' : ($isMale ? 'Primo' : 'Primo / Prima'),
            self::TYPE_PARENT_IN_LAW => $isFemale ? 'Suegra' : ($isMale ? 'Suegro' : 'Suegro / Suegra'),
            self::TYPE_CHILD_IN_LAW => $isFemale ? 'Nuera' : ($isMale ? 'Yerno' : 'Yerno / Nuera'),
            self::TYPE_SIBLING_IN_LAW => $isFemale ? 'Cuñada' : ($isMale ? 'Cuñado' : 'Cuñado / Cuñada'),
            default => 'Otro familiar',
        };
    }

    /**
     * Return the reciprocal relationship type when A is `$type` of B.
     * Example: if A is `parent` of B, then B is `child` of A.
     */
    public function getReciprocalType(string $type): string
    {
        if (! in_array($type, self::SUPPORTED_TYPES, true)) {
            throw new InvalidArgumentException("Tipo de parentesco no soportado: {$type}");
        }

        return match ($type) {
            self::TYPE_PARENT => self::TYPE_CHILD,
            self::TYPE_CHILD => self::TYPE_PARENT,
            self::TYPE_GRANDPARENT => self::TYPE_GRANDCHILD,
            self::TYPE_GRANDCHILD => self::TYPE_GRANDPARENT,
            self::TYPE_UNCLE_AUNT => self::TYPE_NEPHEW_NIECE,
            self::TYPE_NEPHEW_NIECE => self::TYPE_UNCLE_AUNT,
            self::TYPE_PARENT_IN_LAW => self::TYPE_CHILD_IN_LAW,
            self::TYPE_CHILD_IN_LAW => self::TYPE_PARENT_IN_LAW,
            self::TYPE_SPOUSE => self::TYPE_SPOUSE,
            self::TYPE_PARTNER => self::TYPE_PARTNER,
            self::TYPE_SIBLING => self::TYPE_SIBLING,
            self::TYPE_COUSIN => self::TYPE_COUSIN,
            self::TYPE_SIBLING_IN_LAW => self::TYPE_SIBLING_IN_LAW,
            self::TYPE_OTHER => self::TYPE_OTHER,
        };
    }

    /**
     * Determine whether two relationship types are incompatible between the same pair of members.
     */
    public function areTypesIncompatible(string $typeA, string $typeB): bool
    {
        return in_array($typeB, self::INCOMPATIBLE_MAP[$typeA] ?? [], true)
            || in_array($typeA, self::INCOMPATIBLE_MAP[$typeB] ?? [], true);
    }

    /**
     * Create or update a bidirectional relationship between two members of the same family.
     * If `$relationshipType` is 'parent', `$member` is the parent of `$relatedMember`,
     * and `$relatedMember` is the child of `$member`.
     *
     * @return array{forward: FamilyRelationship, reverse: FamilyRelationship}
     */
    public function createBidirectionalRelationship(
        Family $family,
        FamilyMember $member,
        FamilyMember $relatedMember,
        string $relationshipType,
        bool $isDirect = true,
        bool $isVerified = true,
        ?string $notes = null,
    ): array {
        if ($member->family_id !== $family->id || $relatedMember->family_id !== $family->id) {
            throw new InvalidArgumentException('Ambos integrantes deben pertenecer a la misma familia.');
        }

        if ($member->id === $relatedMember->id) {
            throw new InvalidArgumentException('Un integrante no puede tener una relación de parentesco consigo mismo.');
        }

        $reciprocalType = $this->getReciprocalType($relationshipType);

        $this->assertRelationshipConsistency($family->id, $member->id, $relatedMember->id, $relationshipType);

        return DB::transaction(function () use (
            $family,
            $member,
            $relatedMember,
            $relationshipType,
            $reciprocalType,
            $isDirect,
            $isVerified,
            $notes,
        ): array {
            $forward = FamilyRelationship::updateOrCreate(
                [
                    'family_id' => $family->id,
                    'member_id' => $member->id,
                    'related_member_id' => $relatedMember->id,
                    'relationship_type' => $relationshipType,
                ],
                [
                    'is_direct' => $isDirect,
                    'is_verified' => $isVerified,
                    'notes' => $notes,
                ]
            );

            $reverse = FamilyRelationship::updateOrCreate(
                [
                    'family_id' => $family->id,
                    'member_id' => $relatedMember->id,
                    'related_member_id' => $member->id,
                    'relationship_type' => $reciprocalType,
                ],
                [
                    'is_direct' => $isDirect,
                    'is_verified' => $isVerified,
                    'notes' => $notes,
                ]
            );

            $this->auditService->log(
                action: 'family_relationship.created',
                auditable: $forward,
                newValues: [
                    'member_id' => $member->id,
                    'related_member_id' => $relatedMember->id,
                    'relationship_type' => $relationshipType,
                    'reciprocal_type' => $reciprocalType,
                    'is_direct' => $isDirect,
                    'is_verified' => $isVerified,
                ],
                familyId: $family->id,
            );

            return [
                'forward' => $forward,
                'reverse' => $reverse,
            ];
        });
    }

    /**
     * Validate that a proposed relationship does not conflict with existing relationships
     * or create a parent/child cycle.
     */
    public function assertRelationshipConsistency(
        int $familyId,
        int $memberId,
        int $relatedMemberId,
        string $relationshipType,
    ): void {
        $existingTypes = FamilyRelationship::query()
            ->where('family_id', $familyId)
            ->where('member_id', $memberId)
            ->where('related_member_id', $relatedMemberId)
            ->pluck('relationship_type')
            ->all();

        $incompatibleTypes = self::INCOMPATIBLE_MAP[$relationshipType] ?? [];

        foreach ($existingTypes as $existingType) {
            if (in_array($existingType, $incompatibleTypes, true)) {
                throw new InvalidArgumentException(
                    "Inconsistencia de parentesco: no se puede registrar '{$relationshipType}' cuando ya existe '{$existingType}' entre los mismos integrantes."
                );
            }
        }

        if ($relationshipType === self::TYPE_PARENT) {
            if ($this->isAncestorOf($familyId, $relatedMemberId, $memberId)) {
                throw new InvalidArgumentException(
                    'Inconsistencia jerárquica: el integrante hijo ya es ancestro del integrante padre.'
                );
            }
        } elseif ($relationshipType === self::TYPE_CHILD) {
            if ($this->isAncestorOf($familyId, $memberId, $relatedMemberId)) {
                throw new InvalidArgumentException(
                    'Inconsistencia jerárquica: el integrante padre ya es descendiente del integrante hijo.'
                );
            }
        }
    }

    /**
     * Check if `$potentialAncestorId` is already an ancestor of `$descendantId`.
     */
    public function isAncestorOf(
        int $familyId,
        int $potentialAncestorId,
        int $descendantId,
        bool $verifiedOnly = false,
    ): bool {
        $visited = [];
        $queue = [$potentialAncestorId];

        while ($queue !== []) {
            $current = array_shift($queue);

            if ($current === $descendantId) {
                return true;
            }

            if (isset($visited[$current])) {
                continue;
            }

            $visited[$current] = true;

            $query = FamilyRelationship::query()
                ->where('family_id', $familyId)
                ->where('member_id', $current)
                ->where('relationship_type', self::TYPE_PARENT);

            if ($verifiedOnly) {
                $query->where('is_verified', true);
            }

            $childrenIds = $query->pluck('related_member_id')->all();

            foreach ($childrenIds as $childId) {
                $childId = (int) $childId;
                if (! isset($visited[$childId])) {
                    $queue[] = $childId;
                }
            }
        }

        return false;
    }

    /**
     * Remove bidirectional relationships between two family members.
     */
    public function removeRelationship(
        Family $family,
        int $memberId,
        int $relatedMemberId,
        ?string $relationshipType = null,
    ): int {
        return DB::transaction(function () use ($family, $memberId, $relatedMemberId, $relationshipType): int {
            $query = FamilyRelationship::query()->where('family_id', $family->id);

            if ($relationshipType !== null) {
                $reciprocal = $this->getReciprocalType($relationshipType);

                $deleted = $query->where(function ($q) use ($memberId, $relatedMemberId, $relationshipType, $reciprocal): void {
                    $q->where(function ($sub) use ($memberId, $relatedMemberId, $relationshipType): void {
                        $sub->where('member_id', $memberId)
                            ->where('related_member_id', $relatedMemberId)
                            ->where('relationship_type', $relationshipType);
                    })->orWhere(function ($sub) use ($memberId, $relatedMemberId, $reciprocal): void {
                        $sub->where('member_id', $relatedMemberId)
                            ->where('related_member_id', $memberId)
                            ->where('relationship_type', $reciprocal);
                    });
                })->delete();
            } else {
                $deleted = $query->where(function ($q) use ($memberId, $relatedMemberId): void {
                    $q->where(function ($sub) use ($memberId, $relatedMemberId): void {
                        $sub->where('member_id', $memberId)
                            ->where('related_member_id', $relatedMemberId);
                    })->orWhere(function ($sub) use ($memberId, $relatedMemberId): void {
                        $sub->where('member_id', $relatedMemberId)
                            ->where('related_member_id', $memberId);
                    });
                })->delete();
            }

            if ($deleted > 0) {
                $this->auditService->log(
                    action: 'family_relationship.deleted',
                    oldValues: [
                        'member_id' => $memberId,
                        'related_member_id' => $relatedMemberId,
                        'relationship_type' => $relationshipType,
                    ],
                    familyId: $family->id,
                );
            }

            return $deleted;
        });
    }

    /**
     * Get all relationships for a specific member within their family.
     *
     * @return Collection<int, FamilyRelationship>
     */
    public function getMemberRelationships(FamilyMember $member): Collection
    {
        return FamilyRelationship::query()
            ->where('family_id', $member->family_id)
            ->where('member_id', $member->id)
            ->with('relatedMember')
            ->get();
    }
}
