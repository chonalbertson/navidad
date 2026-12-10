<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FamilyMember;
use App\Models\FamilyRelationship;
use App\Services\RelationshipResolverService;
use App\Services\RelationshipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class RelationshipController extends Controller
{
    /**
     * Map Spanish kinship labels or canonical keys to RelationshipService constants.
     */
    public static function normalizeRelationshipType(string $rawType): string
    {
        $normalized = mb_strtolower(trim($rawType));

        return match ($normalized) {
            'padre', 'madre', 'padre / madre', 'progenitor', RelationshipService::TYPE_PARENT => RelationshipService::TYPE_PARENT,
            'hijo', 'hija', 'hijo / hija', RelationshipService::TYPE_CHILD => RelationshipService::TYPE_CHILD,
            'esposo', 'esposa', 'cónyuge', 'conyuge', RelationshipService::TYPE_SPOUSE => RelationshipService::TYPE_SPOUSE,
            'pareja', 'esposo/pareja', 'conviviente', RelationshipService::TYPE_PARTNER => RelationshipService::TYPE_PARTNER,
            'hermano', 'hermana', 'hermano / hermana', RelationshipService::TYPE_SIBLING => RelationshipService::TYPE_SIBLING,
            'abuelo', 'abuela', 'abuelo / abuela', RelationshipService::TYPE_GRANDPARENT => RelationshipService::TYPE_GRANDPARENT,
            'nieto', 'nieta', 'nieto / nieta', RelationshipService::TYPE_GRANDCHILD => RelationshipService::TYPE_GRANDCHILD,
            'tío', 'tio', 'tía', 'tia', 'tío / tía', RelationshipService::TYPE_UNCLE_AUNT => RelationshipService::TYPE_UNCLE_AUNT,
            'sobrino', 'sobrina', 'sobrino / sobrina', RelationshipService::TYPE_NEPHEW_NIECE => RelationshipService::TYPE_NEPHEW_NIECE,
            'primo', 'prima', 'primo / prima', RelationshipService::TYPE_COUSIN => RelationshipService::TYPE_COUSIN,
            'suegro', 'suegra', 'suegro / suegra', RelationshipService::TYPE_PARENT_IN_LAW => RelationshipService::TYPE_PARENT_IN_LAW,
            'yerno', 'nuera', 'yerno / nuera', RelationshipService::TYPE_CHILD_IN_LAW => RelationshipService::TYPE_CHILD_IN_LAW,
            'cuñado', 'cuñada', 'cunado', 'cunada', 'cuñado / cuñada', RelationshipService::TYPE_SIBLING_IN_LAW => RelationshipService::TYPE_SIBLING_IN_LAW,
            default => RelationshipService::TYPE_OTHER,
        };
    }

    /**
     * Display direct, inferred, and ambiguous relationships for the active family.
     */
    public function index(
        Request $request,
        RelationshipService $relationshipService,
        RelationshipResolverService $relationshipResolverService,
    ): View {
        $family = $this->resolveActiveFamily($request);

        $members = FamilyMember::query()
            ->where('family_id', $family->id)
            ->orderBy('generation_level')
            ->orderBy('first_name')
            ->get();

        $relationships = FamilyRelationship::query()
            ->where('family_id', $family->id)
            ->with(['member', 'relatedMember'])
            ->orderByDesc('is_direct')
            ->orderBy('member_id')
            ->get();

        $resolved = $relationshipResolverService->resolveFamilyRelationships($family, false);

        return view('admin.relationships', [
            'family' => $family,
            'members' => $members,
            'relationships' => $relationships,
            'resolved' => $resolved,
            'supportedTypes' => $relationshipService->getSupportedTypes(),
        ]);
    }

    /**
     * Create a bidirectional relationship between two family members.
     */
    public function store(
        Request $request,
        RelationshipService $relationshipService,
    ): JsonResponse|RedirectResponse {
        $family = $this->resolveActiveFamily($request);

        $validated = $request->validate([
            'member_id' => ['required', 'integer'],
            'related_member_id' => ['required', 'integer', 'different:member_id'],
            'relationship_type' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $member = FamilyMember::query()
            ->where('family_id', $family->id)
            ->findOrFail((int) $validated['member_id']);

        $relatedMember = FamilyMember::query()
            ->where('family_id', $family->id)
            ->findOrFail((int) $validated['related_member_id']);

        $canonicalType = self::normalizeRelationshipType($validated['relationship_type']);

        try {
            $pair = $relationshipService->createBidirectionalRelationship(
                family: $family,
                member: $member,
                relatedMember: $relatedMember,
                relationshipType: $canonicalType,
                isDirect: true,
                isVerified: true,
                notes: $validated['notes'] ?? null,
            );
        } catch (InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return redirect()->back()->withInput()->withErrors([
                'relationship' => $exception->getMessage(),
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'created' => true,
                'forward' => $pair['forward'],
                'reverse' => $pair['reverse'],
            ]);
        }

        return redirect()->back()
            ->with('status', "Vínculo familiar entre {$member->full_name} y {$relatedMember->full_name} registrado bidireccionalmente.");
    }

    /**
     * Delete a relationship (and its reciprocal link) by ID or member pair.
     */
    public function destroy(
        Request $request,
        int $id,
        RelationshipService $relationshipService,
    ): JsonResponse|RedirectResponse {
        $family = $this->resolveActiveFamily($request);

        $relationship = FamilyRelationship::query()
            ->where('family_id', $family->id)
            ->findOrFail($id);

        $deletedCount = $relationshipService->removeRelationship(
            family: $family,
            memberId: (int) $relationship->member_id,
            relatedMemberId: (int) $relationship->related_member_id,
            relationshipType: $relationship->relationship_type,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'deleted' => $deletedCount,
            ]);
        }

        return redirect()->back()
            ->with('status', 'Vínculo de parentesco eliminado correctamente.');
    }

    /**
     * Run automatic kinship inference or confirm a specific suggested relationship.
     */
    public function infer(
        Request $request,
        RelationshipResolverService $relationshipResolverService,
    ): JsonResponse|RedirectResponse {
        $family = $this->resolveActiveFamily($request);

        if ($request->filled(['member_id', 'related_member_id', 'relationship_type'])) {
            $canonicalType = self::normalizeRelationshipType((string) $request->input('relationship_type'));

            try {
                $relationshipResolverService->confirmSuggestedRelationship(
                    family: $family,
                    memberId: (int) $request->input('member_id'),
                    relatedMemberId: (int) $request->input('related_member_id'),
                    relationshipType: $canonicalType,
                );
            } catch (InvalidArgumentException $exception) {
                if ($request->expectsJson()) {
                    return response()->json(['message' => $exception->getMessage()], 422);
                }

                return redirect()->back()->withErrors(['relationship' => $exception->getMessage()]);
            }

            if ($request->expectsJson()) {
                return response()->json(['confirmed' => true]);
            }

            return redirect()->back()
                ->with('status', 'Sugerencia de parentesco confirmada y guardada.');
        }

        $resolved = $relationshipResolverService->resolveFamilyRelationships($family, true);

        if ($request->expectsJson()) {
            return response()->json([
                'inferred_count' => count($resolved['inferred']),
                'ambiguous_count' => count($resolved['ambiguous']),
                'resolved' => $resolved,
            ]);
        }

        return redirect()->back()
            ->with('status', sprintf(
                'Motor de inferencia ejecutado: %d relaciones derivadas sincronizadas y %d sugerencias pendientes de confirmación.',
                count($resolved['inferred']),
                count($resolved['ambiguous'])
            ));
    }
}
