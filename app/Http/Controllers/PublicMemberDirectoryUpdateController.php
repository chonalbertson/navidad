<?php

namespace App\Http\Controllers;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Services\AuditService;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PublicMemberDirectoryUpdateController extends Controller
{
    /**
     * Display the standalone public member directory update page.
     */
    public function index(Request $request): View
    {
        $family = $this->resolvePublicFamily();

        $members = FamilyMember::query()
            ->where('family_id', $family->id)
            ->orderBy('generation_level')
            ->orderBy('first_name')
            ->get();

        return view('public.member-directory-update', [
            'family' => $family,
            'members' => $members,
        ]);
    }

    /**
     * Return the editable profile payload for a single family member.
     */
    public function show(Request $request, FamilyMember $member): JsonResponse
    {
        $family = $this->resolvePublicFamily();

        if ((int) $member->family_id !== (int) $family->id) {
            abort(403, 'Este integrante pertenece a otra familia.');
        }

        return response()->json($this->formatMemberPayload($family, $member));
    }

    /**
     * Update a family member's directory data and optional profile photo.
     */
    public function update(
        Request $request,
        FamilyMember $member,
        MediaService $mediaService,
        AuditService $auditService,
    ): JsonResponse|RedirectResponse {
        $family = $this->resolvePublicFamily();

        if ((int) $member->family_id !== (int) $family->id) {
            abort(403, 'Este integrante pertenece a otra familia.');
        }

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'dni' => ['nullable', 'digits:8'],
            'nickname' => ['nullable', 'string', 'max:80'],
            'gender' => ['nullable', 'in:male,female,other'],
            'birth_date' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:30'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);

        $oldValues = $member->toArray();

        $updatePayload = [
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'nickname' => $validated['nickname'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'bio' => $validated['bio'] ?? null,
        ];

        if (Schema::hasColumn('family_members', 'dni')) {
            $updatePayload['dni'] = ! empty($validated['dni']) ? trim((string) $validated['dni']) : null;
        }

        $member->update($updatePayload);

        if ($request->hasFile('photo')) {
            $mediaService->uploadMemberPhoto($member, $request->file('photo'), $request->user());
        }

        $freshMember = $member->fresh() ?? $member;

        $auditService->log(
            action: 'family_member.public_updated',
            auditable: $freshMember,
            oldValues: $oldValues,
            newValues: $freshMember->toArray(),
            familyId: $family->id,
            userId: $request->user()?->id,
            familyMemberId: $freshMember->id,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => true,
                'message' => 'Datos guardados correctamente.',
                'member' => $this->formatMemberPayload($family, $freshMember),
            ]);
        }

        return redirect()->route('public.members-update.index')
            ->with('status', 'Datos guardados correctamente.');
    }

    /**
     * Resolve the target family for the standalone public directory update flow.
     */
    private function resolvePublicFamily(): Family
    {
        return auth()->user()?->currentFamily
            ?? Family::query()->withCount('members')->orderByDesc('members_count')->orderBy('id')->firstOrFail();
    }

    /**
     * Format a family member record for JSON responses.
     *
     * @return array{
     *     id: int,
     *     first_name: string,
     *     last_name: string,
     *     dni: ?string,
     *     nickname: ?string,
     *     gender: ?string,
     *     birth_date: ?string,
     *     phone: ?string,
     *     bio: ?string,
     *     generation_level: int,
     *     photo_url: string
     * }
     */
    private function formatMemberPayload(Family $family, FamilyMember $member): array
    {
        return [
            'id' => $member->id,
            'first_name' => $member->first_name,
            'last_name' => $member->last_name,
            'dni' => $member->dni,
            'nickname' => $member->nickname,
            'gender' => $member->gender,
            'birth_date' => $member->birth_date?->format('Y-m-d'),
            'phone' => $member->phone,
            'bio' => $member->bio,
            'generation_level' => $member->generation_level,
            'photo_url' => route('media.member-photo', [
                'family' => $family->id,
                'member' => $member->id,
            ]),
        ];
    }
}
