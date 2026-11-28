<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FamilyMember;
use App\Services\AuditService;
use App\Services\FamilyMemberExcelService;
use App\Services\FamilyTreeService;
use App\Services\MediaService;
use App\Services\RelationshipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FamilyMemberController extends Controller
{
    /**
     * List all members of the active family with filtering and relationship summary.
     */
    public function index(Request $request, RelationshipService $relationshipService): View|JsonResponse
    {
        $family = $this->resolveActiveFamily($request);

        $search = trim((string) $request->query('search', ''));
        $generation = $request->query('generation');

        $query = FamilyMember::query()
            ->where('family_id', $family->id)
            ->with(['guardian', 'relationships.relatedMember']);

        if ($search !== '') {
            $hasDniColumn = Schema::hasColumn('family_members', 'dni');
            $tokens = array_values(array_filter(preg_split('/\s+/', $search) ?: []));
            foreach ($tokens as $token) {
                $query->where(function ($q) use ($token, $hasDniColumn): void {
                    $q->where('first_name', 'like', "%{$token}%")
                        ->orWhere('last_name', 'like', "%{$token}%")
                        ->orWhere('nickname', 'like', "%{$token}%")
                        ->orWhere('email', 'like', "%{$token}%")
                        ->orWhere('phone', 'like', "%{$token}%");

                    if ($hasDniColumn) {
                        $q->orWhere('dni', 'like', "%{$token}%");
                    }
                });
            }
        }

        if ($generation !== null && $generation !== '') {
            $query->where('generation_level', (int) $generation);
        }

        $members = $query->orderBy('generation_level')
            ->orderBy('first_name')
            ->get();

        $supportedRelationships = $relationshipService->getSupportedTypes();

        if ($request->expectsJson() || $request->ajax()) {
            $html = view('admin.partials.member-cards', [
                'family' => $family,
                'members' => $members,
                'supportedRelationships' => $supportedRelationships,
            ])->render();

            $suggestions = $members->take(6)->map(fn (FamilyMember $m): array => [
                'id' => $m->id,
                'full_name' => $m->full_name,
                'dni' => $m->dni,
                'phone' => $m->phone,
                'generation_level' => $m->generation_level,
                'photo_url' => route('media.member-photo', ['family' => $family->id, 'member' => $m->id]),
            ])->values()->all();

            return response()->json([
                'total' => $members->count(),
                'html' => $html,
                'suggestions' => $suggestions,
            ]);
        }

        $allMembers = FamilyMember::query()
            ->where('family_id', $family->id)
            ->orderBy('first_name')
            ->get();

        return view('admin.members', [
            'family' => $family,
            'members' => $members,
            'allMembers' => $allMembers,
            'supportedRelationships' => $supportedRelationships,
            'search' => $search,
            'selectedGeneration' => $generation,
        ]);
    }

    /**
     * Store a new family member and optional initial relationship or profile photo.
     */
    public function store(
        Request $request,
        FamilyTreeService $familyTreeService,
        MediaService $mediaService,
    ): RedirectResponse {
        $family = $this->resolveActiveFamily($request);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'dni' => ['nullable', 'digits:8'],
            'nickname' => ['nullable', 'string', 'max:80'],
            'gender' => ['nullable', 'string', 'max:20'],
            'birth_date' => ['nullable', 'date'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'is_minor' => ['nullable', 'boolean'],
            'guardian_member_id' => ['nullable', 'integer'],
            'generation_level' => ['nullable', 'integer', 'min:-5', 'max:5'],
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
            return redirect()->back()->withInput()->withErrors(['member' => $exception->getMessage()]);
        }

        return redirect()->route('admin.members')
            ->with('status', "Integrante \"{$member->full_name}\" registrado correctamente.");
    }

    /**
     * Update an existing family member.
     */
    public function update(
        Request $request,
        FamilyMember $member,
        MediaService $mediaService,
        AuditService $auditService,
    ): RedirectResponse {
        $family = $this->resolveActiveFamily($request);
        if ((int) $member->family_id !== (int) $family->id) {
            abort(403, 'Este integrante pertenece a otra familia.');
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'dni' => ['nullable', 'digits:8'],
            'nickname' => ['nullable', 'string', 'max:80'],
            'gender' => ['nullable', 'string', 'max:20'],
            'birth_date' => ['nullable', 'date'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'is_minor' => ['nullable', 'boolean'],
            'guardian_member_id' => ['nullable', 'integer'],
            'generation_level' => ['nullable', 'integer', 'min:-5', 'max:5'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);

        $oldValues = $member->toArray();

        $updatePayload = [
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'nickname' => $validated['nickname'] ?? null,
            'gender' => $validated['gender'] ?? $member->gender,
            'birth_date' => $validated['birth_date'] ?? null,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'bio' => $validated['bio'] ?? null,
            'is_minor' => $request->boolean('is_minor'),
            'guardian_member_id' => ! empty($validated['guardian_member_id']) ? (int) $validated['guardian_member_id'] : null,
            'generation_level' => isset($validated['generation_level']) ? (int) $validated['generation_level'] : $member->generation_level,
            'status' => $validated['status'] ?? $member->status,
        ];

        if (Schema::hasColumn('family_members', 'dni')) {
            $updatePayload['dni'] = ! empty($validated['dni']) ? trim((string) $validated['dni']) : null;
        }

        $member->update($updatePayload);

        if ($request->hasFile('photo')) {
            $mediaService->uploadMemberPhoto($member, $request->file('photo'), $request->user());
        }

        $auditService->log(
            action: 'family_member.updated',
            auditable: $member,
            oldValues: $oldValues,
            newValues: $member->fresh()->toArray(),
            familyId: $family->id,
            userId: $request->user()?->id,
        );

        return redirect()->route('admin.members')
            ->with('status', "Datos de \"{$member->full_name}\" actualizados.");
    }

    /**
     * Remove a family member from the active family.
     */
    public function destroy(
        Request $request,
        FamilyMember $member,
        AuditService $auditService,
    ): RedirectResponse {
        $family = $this->resolveActiveFamily($request);
        if ((int) $member->family_id !== (int) $family->id) {
            abort(403, 'Este integrante pertenece a otra familia.');
        }

        $fullName = $member->full_name;
        $oldValues = $member->toArray();
        $member->delete();

        $auditService->log(
            action: 'family_member.deleted',
            oldValues: $oldValues,
            familyId: $family->id,
            userId: $request->user()?->id,
        );

        return redirect()->route('admin.members')
            ->with('status', "Integrante \"{$fullName}\" eliminado.");
    }

    /**
     * Export all family members of the active family to an Excel (.xlsx) spreadsheet.
     */
    public function export(
        Request $request,
        FamilyMemberExcelService $excelService,
    ): BinaryFileResponse {
        $family = $this->resolveActiveFamily($request);
        $filePath = $excelService->exportToXlsx($family);
        $slug = Str::slug($family->name ?: 'familia');
        $fileName = "integrantes-{$slug}-".now()->format('Y-m-d').'.xlsx';

        return response()->download(
            $filePath,
            $fileName,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    /**
     * Import new family members or update existing ones from an uploaded Excel/CSV file.
     */
    public function import(
        Request $request,
        FamilyMemberExcelService $excelService,
    ): RedirectResponse {
        $family = $this->resolveActiveFamily($request);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
        ]);

        try {
            $summary = $excelService->importFromFile(
                family: $family,
                file: $validated['file'],
                userId: $request->user()?->id,
            );
        } catch (InvalidArgumentException $exception) {
            return redirect()->route('admin.members')
                ->withErrors(['excel' => $exception->getMessage()]);
        }

        $message = "Importación completada: {$summary['updated']} actualizados, {$summary['created']} creados";
        if ($summary['skipped'] > 0) {
            $message .= ", {$summary['skipped']} omitidos";
        }
        $message .= '.';

        $redirect = redirect()->route('admin.members')->with('status', $message);
        if (! empty($summary['errors'])) {
            $redirect->withErrors(['excel' => implode(' | ', array_slice($summary['errors'], 0, 5))]);
        }

        return $redirect;
    }
}
