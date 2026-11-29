<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AuthenticateParticipantSession;
use App\Models\EventMedia;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Services\MediaService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class MediaController extends Controller
{
    /**
     * Stream a private EventMedia asset only to authorized family administrators or participants.
     */
    public function serve(Request $request, EventMedia $media, MediaService $mediaService): Response
    {
        $participantFamilyId = $request->session()->get(AuthenticateParticipantSession::SESSION_FAMILY_ID_KEY)
            ?? $request->session()->get('participant_family_id');

        try {
            $mediaService->assertCanAccessMedia(
                media: $media,
                user: $request->user(),
                participantFamilyId: $participantFamilyId !== null ? (int) $participantFamilyId : null,
            );
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        }

        $disk = $media->disk ?: MediaService::DEFAULT_DISK;
        $path = $request->boolean('thumb') && ! empty($media->thumbnail_path)
            ? $media->thumbnail_path
            : $media->file_path;

        if (empty($path) || ! Storage::disk($disk)->exists($path)) {
            abort(404, 'Archivo multimedia no encontrado.');
        }

        return Storage::disk($disk)->response($path, null, [
            'Content-Type' => $media->mime_type ?: 'image/jpeg',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Stream a family member's private photo (or a fallback SVG avatar) to authorized family members.
     */
    public function memberPhoto(Request $request, Family $family, FamilyMember $member): Response
    {
        if ((int) $member->family_id !== (int) $family->id) {
            abort(404);
        }

        $user = $request->user();
        $participantFamilyId = $request->session()->get(AuthenticateParticipantSession::SESSION_FAMILY_ID_KEY)
            ?? $request->session()->get('participant_family_id');

        $authorized = ($user !== null && $user->canAccessFamily($family->id))
            || ($participantFamilyId !== null && (int) $participantFamilyId === (int) $family->id);

        if (! $authorized) {
            abort(403, 'No tiene autorización para ver fotografías de esta familia.');
        }

        return self::streamMemberPhoto($member);
    }

    /**
     * Stream a family member's stored photo or fallback SVG avatar.
     */
    public static function streamMemberPhoto(FamilyMember $member): Response
    {
        if (! empty($member->photo_path)) {
            foreach ([MediaService::DEFAULT_DISK, 'public'] as $disk) {
                if (Storage::disk($disk)->exists($member->photo_path)) {
                    return Storage::disk($disk)->response($member->photo_path, null, [
                        'Cache-Control' => 'private, max-age=3600',
                    ]);
                }
            }
        }

        $initials = mb_strtoupper(mb_substr($member->first_name, 0, 1).mb_substr($member->last_name, 0, 1));
        $svg = <<<SVG
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" width="120" height="120">
            <rect width="120" height="120" rx="60" fill="#123D32"/>
            <circle cx="60" cy="60" r="56" fill="none" stroke="#D4AF37" stroke-width="3"/>
            <text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#D4AF37" font-family="sans-serif" font-weight="bold" font-size="40">{$initials}</text>
        </svg>
        SVG;

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
