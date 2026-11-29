<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use App\Services\AuditService;
use App\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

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
     * Stream a member's photo or fallback SVG avatar for the public directory page.
     */
    public function photo(FamilyMember $member): Response
    {
        $family = $this->resolvePublicFamily();

        if ((int) $member->family_id !== (int) $family->id) {
            abort(403, 'Este integrante pertenece a otra familia.');
        }

        return MediaController::streamMemberPhoto($member);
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
            'wishlist_items' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'image', 'max:8192'],
        ]);

        $oldValues = $member->toArray();

        $wishlistRaw = (string) ($validated['wishlist_items'] ?? $validated['bio'] ?? '');
        $wishlistLines = array_values(array_filter(
            array_map('trim', preg_split('/\r\n|\r|\n/', $wishlistRaw) ?: []),
            static fn (string $line): bool => $line !== ''
        ));

        $rawPhone = preg_replace('/\D/', '', (string) ($validated['phone'] ?? '')) ?? '';
        if (str_starts_with($rawPhone, '51') && strlen($rawPhone) === 11) {
            $normalizedPhone = '+'.$rawPhone;
        } elseif ($rawPhone !== '') {
            $normalizedPhone = '+51'.substr($rawPhone, 0, 9);
        } else {
            $normalizedPhone = null;
        }

        $updatePayload = [
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'nickname' => array_key_exists('nickname', $validated) ? $validated['nickname'] : $member->nickname,
            'gender' => $validated['gender'] ?? null,
            'birth_date' => $validated['birth_date'] ?? null,
            'phone' => $normalizedPhone,
            'bio' => $wishlistLines !== [] ? mb_substr(implode("\n", $wishlistLines), 0, 1000) : null,
        ];

        if (Schema::hasColumn('family_members', 'dni')) {
            $updatePayload['dni'] = ! empty($validated['dni']) ? trim((string) $validated['dni']) : null;
        }

        $member->update($updatePayload);

        $this->syncMemberWishlist($family, $member, $wishlistLines);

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
        $wishlist = Wishlist::query()
            ->where('family_id', $family->id)
            ->where('family_member_id', $member->id)
            ->with('items')
            ->latest('id')
            ->first();

        $wishlistText = $wishlist && $wishlist->items->isNotEmpty()
            ? $wishlist->items->pluck('name')->implode("\n")
            : (string) ($member->bio ?? '');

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
            'wishlist_items' => $wishlistText,
            'generation_level' => $member->generation_level,
            'photo_url' => route('public.members-update.photo', [
                'member' => $member->id,
            ]),
        ];
    }

    /**
     * Sync the member's wishlist lines into the admin Wishlist & WishlistItem tables.
     *
     * @param  array<int, string>  $wishlistLines
     */
    private function syncMemberWishlist(Family $family, FamilyMember $member, array $wishlistLines): void
    {
        $participant = EventParticipant::query()
            ->where('family_id', $family->id)
            ->where('family_member_id', $member->id)
            ->latest('id')
            ->first();

        $event = $participant?->event
            ?? Event::query()
                ->where('family_id', $family->id)
                ->whereNotIn('status', ['cancelled'])
                ->latest('id')
                ->first();

        if ($event === null) {
            return;
        }

        DB::transaction(function () use ($family, $member, $participant, $event, $wishlistLines): void {
            $wishlist = Wishlist::query()
                ->where('family_id', $family->id)
                ->where('event_id', $event->id)
                ->where('family_member_id', $member->id)
                ->first();

            if ($wishlist === null) {
                $wishlist = Wishlist::create([
                    'family_id' => $family->id,
                    'event_id' => $event->id,
                    'event_participant_id' => $participant?->id,
                    'family_member_id' => $member->id,
                    'title' => "Lista de Deseos de {$member->first_name}",
                ]);
            } elseif ($participant !== null && $wishlist->event_participant_id === null) {
                $wishlist->update(['event_participant_id' => $participant->id]);
            }

            $wishlist->items()->delete();

            foreach ($wishlistLines as $idx => $line) {
                WishlistItem::create([
                    'wishlist_id' => $wishlist->id,
                    'family_id' => $family->id,
                    'name' => mb_substr($line, 0, 255),
                    'priority' => 'medium',
                    'sort_order' => $idx + 1,
                ]);
            }
        });
    }
}
