<?php

namespace App\Http\Controllers;

use App\Http\Middleware\AuthenticateParticipantSession;
use App\Services\AccessCodeService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ParticipantAccessController extends Controller
{
    /**
     * Display the secret personal access code entry screen.
     */
    public function show(Request $request): View
    {
        $prefilledCode = (string) $request->query('code', '');

        return view('participant.access', [
            'prefilledCode' => $prefilledCode,
        ]);
    }

    /**
     * Validate the participant's personal access code and establish their private portal session.
     */
    public function authenticate(
        Request $request,
        AccessCodeService $accessCodeService,
    ): RedirectResponse|JsonResponse {
        $rawCode = (string) ($request->input('code') ?? $request->input('access_code') ?? '');
        $trimmedCode = trim($rawCode);

        if ($trimmedCode === '' || (ctype_digit($trimmedCode) && strlen($trimmedCode) !== 8)) {
            throw ValidationException::withMessages([
                'code' => 'Ingrese bien carajo',
            ]);
        }

        try {
            $participant = $accessCodeService->authenticateByCode($rawCode, (string) $request->ip());
        } catch (DomainException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                    'errors' => ['code' => [$exception->getMessage()]],
                ], 422);
            }

            throw ValidationException::withMessages([
                'code' => $exception->getMessage(),
            ]);
        }

        $request->session()->put([
            AuthenticateParticipantSession::SESSION_PARTICIPANT_ID_KEY => $participant->id,
            AuthenticateParticipantSession::SESSION_FAMILY_ID_KEY => $participant->family_id,
            AuthenticateParticipantSession::SESSION_EVENT_ID_KEY => $participant->event_id,
            'participant_id' => $participant->id,
            'participant_member_id' => $participant->family_member_id,
            'participant_event_id' => $participant->event_id,
            'participant_family_id' => $participant->family_id,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'authenticated' => true,
                'redirect' => route('participant.my-gift'),
            ]);
        }

        return redirect()->route('participant.my-gift')
            ->with('status', "¡Bienvenido(a), {$participant->member?->first_name}!");
    }

    /**
     * Clear the participant's private session.
     */
    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget([
            AuthenticateParticipantSession::SESSION_PARTICIPANT_ID_KEY,
            AuthenticateParticipantSession::SESSION_FAMILY_ID_KEY,
            AuthenticateParticipantSession::SESSION_EVENT_ID_KEY,
            'participant_id',
            'participant_member_id',
            'participant_event_id',
            'participant_family_id',
        ]);

        return redirect()->route('participate')
            ->with('status', 'Has cerrado tu sesión de participante de forma segura.');
    }
}
