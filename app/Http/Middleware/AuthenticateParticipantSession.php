<?php

namespace App\Http\Middleware;

use App\Models\EventParticipant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateParticipantSession
{
    public const SESSION_PARTICIPANT_ID_KEY = 'portal_participant_id';

    public const SESSION_FAMILY_ID_KEY = 'portal_family_id';

    public const SESSION_EVENT_ID_KEY = 'portal_event_id';

    /**
     * Verify that a participant is authenticated via their personal FamilyAccessCode session.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $participantId = $request->session()->get(self::SESSION_PARTICIPANT_ID_KEY)
            ?? $request->session()->get('participant_id');

        if (! $participantId) {
            return $this->unauthenticatedResponse($request);
        }

        /** @var EventParticipant|null $participant */
        $participant = EventParticipant::query()
            ->with(['event', 'member', 'family'])
            ->find((int) $participantId);

        if ($participant === null || $participant->event === null || $participant->member === null) {
            $request->session()->forget([
                self::SESSION_PARTICIPANT_ID_KEY,
                self::SESSION_FAMILY_ID_KEY,
                self::SESSION_EVENT_ID_KEY,
                'participant_id',
            ]);

            return $this->unauthenticatedResponse($request);
        }

        $sessionFamilyId = $request->session()->get(self::SESSION_FAMILY_ID_KEY)
            ?? $request->session()->get('participant_family_id');
        if ($sessionFamilyId !== null && (int) $sessionFamilyId !== (int) $participant->family_id) {
            abort(403, 'Sesión de participante inválida para esta familia.');
        }

        $request->attributes->set('participant', $participant);
        $request->attributes->set('participant_member', $participant->member);
        $request->attributes->set('participant_event', $participant->event);

        return $next($request);
    }

    protected function unauthenticatedResponse(Request $request): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Debe ingresar su código personal de acceso para continuar.',
            ], 401);
        }

        if (Route::has('participate')) {
            return redirect()->route('participate');
        }

        if (Route::has('portal.login')) {
            return redirect()->route('portal.login');
        }

        return redirect('/participate');
    }
}
