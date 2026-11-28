<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FamilyMember;
use App\Services\FamilyTreeService;
use App\Services\MediaService;
use App\Services\RelationshipResolverService;
use App\Services\RelationshipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class FamilyTreeController extends Controller
{
    /**
     * Render the Interactive Visual & Form-Guided Family Tree Builder (Modalidad A + Modalidad B).
     */
    public function index(
        Request $request,
        FamilyTreeService $familyTreeService,
        RelationshipService $relationshipService,
        RelationshipResolverService $relationshipResolverService,
    ): View {
        $family = $this->resolveActiveFamily($request);

        $treeGraph = $familyTreeService->getTreeGraph($family);
        $resolvedRelationships = $relationshipResolverService->resolveFamilyRelationships($family, false);

        return view('admin.family-tree', [
            'family' => $family,
            'treeGraph' => $treeGraph,
            'resolvedRelationships' => $resolvedRelationships,
            'supportedTypes' => $relationshipService->getSupportedTypes(),
        ]);
    }

    /**
     * Persist updated X/Y coordinates of a dragged node on the visual tree canvas.
     */
    public function updateNodePosition(
        Request $request,
        FamilyTreeService $familyTreeService,
    ): JsonResponse|RedirectResponse {
        $family = $this->resolveActiveFamily($request);

        $validated = $request->validate([
            'member_id' => ['required', 'integer'],
            'x' => ['required', 'integer'],
            'y' => ['required', 'integer'],
            'generation_level' => ['nullable', 'integer', 'min:-5', 'max:5'],
        ]);

        $member = FamilyMember::query()
            ->where('family_id', $family->id)
            ->findOrFail((int) $validated['member_id']);

        $updated = $familyTreeService->updateNodePosition(
            family: $family,
            member: $member,
            x: (int) $validated['x'],
            y: (int) $validated['y'],
            generationLevel: isset($validated['generation_level']) ? (int) $validated['generation_level'] : null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => true,
                'member' => [
                    'id' => $updated->id,
                    'tree_position_x' => $updated->tree_position_x,
                    'tree_position_y' => $updated->tree_position_y,
                    'generation_level' => $updated->generation_level,
                ],
            ]);
        }

        return redirect()->route('admin.family-tree')
            ->with('status', "Posición de {$updated->full_name} guardada.");
    }

    /**
     * Automatically organize generation levels and node coordinates for the entire family tree.
     */
    public function autoLayout(
        Request $request,
        FamilyTreeService $familyTreeService,
    ): JsonResponse|RedirectResponse {
        $family = $this->resolveActiveFamily($request);
        $familyTreeService->autoLayoutTree($family);

        if ($request->expectsJson()) {
            return response()->json([
                'organized' => true,
                'tree' => $familyTreeService->getTreeGraph($family),
            ]);
        }

        return redirect()->route('admin.family-tree')
            ->with('status', 'El árbol genealógico ha sido reorganizado automáticamente por generaciones.');
    }

    /**
     * Add a new family member directly from the visual tree canvas and link them to an existing node.
     */
    public function addMemberWithRelationship(
        Request $request,
        FamilyTreeService $familyTreeService,
        MediaService $mediaService,
    ): JsonResponse|RedirectResponse {
        $family = $this->resolveActiveFamily($request);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'nickname' => ['nullable', 'string', 'max:80'],
            'gender' => ['nullable', 'string', 'max:20'],
            'birth_date' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'is_minor' => ['nullable', 'boolean'],
            'generation_level' => ['nullable', 'integer', 'min:-5', 'max:5'],
            'tree_position_x' => ['nullable', 'integer'],
            'tree_position_y' => ['nullable', 'integer'],
            'related_member_id' => ['nullable', 'integer'],
            'relationship_type' => ['nullable', 'string', 'max:40'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);

        $validated['is_minor'] = $request->boolean('is_minor');
        $relatedMemberId = ! empty($validated['related_member_id']) ? (int) $validated['related_member_id'] : null;
        $relationshipType = ! empty($validated['relationship_type'])
            ? RelationshipController::normalizeRelationshipType((string) $validated['relationship_type'])
            : null;

        try {
            $member = $familyTreeService->addMemberWithRelationship(
                family: $family,
                memberData: $validated,
                relatedMemberId: $relatedMemberId,
                relationshipType: $relationshipType,
            );

            if ($request->hasFile('photo')) {
                $mediaService->uploadMemberPhoto($member, $request->file('photo'), $request->user());
            }
        } catch (InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return redirect()->back()->withErrors(['tree' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'created' => true,
                'tree' => $familyTreeService->getTreeGraph($family),
            ]);
        }

        return redirect()->route('admin.family-tree')
            ->with('status', "Integrante \"{$member->full_name}\" agregado al árbol familiar.");
    }
}
