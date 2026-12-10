<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ImpossibleDrawException;
use App\Http\Controllers\Controller;
use App\Models\Draw;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\EventRestriction;
use App\Models\FamilyAccessCode;
use App\Models\FamilyMember;
use App\Services\AccessCodeService;
use App\Services\AuditService;
use App\Services\EventService;
use App\Services\FamilyMemberExcelService;
use App\Services\GiftDrawFeasibilityService;
use App\Services\GiftDrawService;
use App\Services\NotificationService;
use App\Services\ParticipantService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EventController extends Controller
{
    /**
     * List all events for the active family.
     */
    public function index(Request $request, EventService $eventService): View
    {
        $family = $this->resolveActiveFamily($request);
        $selectedYear = $request->filled('year') ? (int) $request->input('year') : null;

        $allEvents = Event::query()
            ->where('family_id', $family->id)
            ->with(['giftBudget', 'activeDraw'])
            ->withCount([
                'participants',
                'participants as confirmed_participants_count' => fn ($q) => $q->where('status', ParticipantService::STATUS_CONFIRMED),
                'participants as revealed_participants_count' => fn ($q) => $q->where('has_revealed', true),
            ])
            ->orderByDesc('celebration_date')
            ->orderByDesc('id')
            ->get();

        $availableYears = $allEvents
            ->map(fn (Event $event): string => (string) ($event->celebration_date?->format('Y') ?? $event->created_at?->format('Y') ?? ''))
            ->filter()
            ->unique()
            ->values();

        $events = $selectedYear !== null
            ? $allEvents->filter(
                fn (Event $event): bool => (int) ($event->celebration_date?->format('Y') ?? $event->created_at?->format('Y') ?? 0) === $selectedYear
            )->values()
            : $allEvents;

        return view('admin.events.index', [
            'family' => $family,
            'events' => $events,
            'availableYears' => $availableYears,
            'selectedYear' => $selectedYear,
            'defaultRestrictions' => $eventService->getDefaultRestrictionSettings(),
        ]);
    }

    /**
     * Create a new family event.
     */
    public function store(Request $request, EventService $eventService): RedirectResponse
    {
        $family = $this->resolveActiveFamily($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'event_type' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'celebration_date' => ['required', 'date'],
            'opens_at' => ['nullable', 'date'],
            'registration_deadline' => ['nullable', 'date'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'min_budget' => ['required', 'numeric', 'min:0'],
            'max_budget' => ['required', 'numeric', 'min:0'],
            'recommended_budget' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10', 'in:PEN,USD,EUR'],
            'max_participants' => ['nullable', 'integer', 'min:2', 'max:500'],
            'status' => ['nullable', 'string'],
            'budget_comments' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $event = $eventService->createEvent($family, $validated, $request->user()?->id);
        } catch (InvalidArgumentException|DomainException $exception) {
            return redirect()->back()->withInput()->withErrors(['event' => $exception->getMessage()]);
        }

        return redirect()->route('admin.events.participants', $event)
            ->with('status', "Evento \"{$event->name}\" creado con éxito. Ahora agrega a los participantes.");
    }

    /**
     * Update an existing event.
     */
    public function update(
        Request $request,
        Event $event,
        EventService $eventService,
    ): RedirectResponse {
        $this->assertEventBelongsToActiveFamily($request, $event);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'event_type' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:2000'],
            'celebration_date' => ['required', 'date'],
            'opens_at' => ['nullable', 'date'],
            'registration_deadline' => ['nullable', 'date'],
            'year' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'min_budget' => ['required', 'numeric', 'min:0'],
            'max_budget' => ['required', 'numeric', 'min:0'],
            'recommended_budget' => ['nullable', 'numeric', 'min:0'],
            'currency' => ['nullable', 'string', 'max:10', 'in:PEN,USD,EUR'],
            'max_participants' => ['nullable', 'integer', 'min:2', 'max:500'],
            'status' => ['nullable', 'string'],
            'budget_comments' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $eventService->updateEvent($event, $validated, $request->user()?->id);

            if (! empty($validated['status']) && $validated['status'] !== $event->status) {
                $eventService->changeStatus($event, (string) $validated['status'], $request->user()?->id);
            }
        } catch (InvalidArgumentException|DomainException $exception) {
            return redirect()->back()->withInput()->withErrors(['event' => $exception->getMessage()]);
        }

        return redirect()->back()
            ->with('status', "Evento \"{$event->name}\" actualizado correctamente.");
    }

    /**
     * Delete (soft-delete) an event belonging to the active family.
     */
    public function destroy(
        Request $request,
        Event $event,
        AuditService $auditService,
    ): RedirectResponse {
        $family = $this->assertEventBelongsToActiveFamily($request, $event);

        $eventName = $event->name;
        $oldValues = $event->toArray();
        $event->delete();

        $auditService->log(
            action: 'event.deleted',
            oldValues: $oldValues,
            familyId: $family->id,
            userId: $request->user()?->id,
        );

        return redirect()->route('admin.events')
            ->with('status', "Evento \"{$eventName}\" eliminado correctamente.");
    }

    /**
     * Manage participants, personal secret codes, WhatsApp sharing, and reveal tracking for an event.
     */
    public function participants(
        Request $request,
        Event $event,
        ParticipantService $participantService,
        AccessCodeService $accessCodeService,
        NotificationService $notificationService,
    ): View {
        $family = $this->assertEventBelongsToActiveFamily($request, $event);

        $participants = EventParticipant::query()
            ->where('family_id', $family->id)
            ->where('event_id', $event->id)
            ->with(['member', 'activeAccessCode', 'wishlist.items'])
            ->orderBy('id')
            ->get();

        $decryptedCodes = [];
        $whatsappShareUrls = [];

        foreach ($participants as $participant) {
            if ($participant->activeAccessCode !== null) {
                $plainCode = $accessCodeService->getDecryptedCodeForAdmin($participant->activeAccessCode);
                if ($plainCode !== null) {
                    $decryptedCodes[$participant->id] = $plainCode;
                    $whatsappShareUrls[$participant->id] = $notificationService->getManualAccessCodeShareUrl($participant, $plainCode);
                }
            }
        }

        $existingMemberIds = $participants->pluck('family_member_id')->all();

        $availableMembers = FamilyMember::query()
            ->where('family_id', $family->id)
            ->whereNotIn('id', $existingMemberIds)
            ->orderBy('generation_level')
            ->orderBy('first_name')
            ->get();

        $allMembers = FamilyMember::query()
            ->where('family_id', $family->id)
            ->orderBy('generation_level')
            ->orderBy('first_name')
            ->get();

        $stats = $participantService->getParticipationStats($event);

        return view('admin.events.participants', [
            'family' => $family,
            'event' => $event->load('activeDraw'),
            'participants' => $participants,
            'availableMembers' => $availableMembers,
            'allMembers' => $allMembers,
            'decryptedCodes' => $decryptedCodes,
            'whatsappShareUrls' => $whatsappShareUrls,
            'stats' => $stats,
        ]);
    }

    /**
     * Handle participant actions (adding single/bulk participants, or action-dispatched operations).
     */
    public function storeParticipant(
        Request $request,
        Event $event,
        ParticipantService $participantService,
        AccessCodeService $accessCodeService,
        NotificationService $notificationService,
    ): RedirectResponse|JsonResponse {
        $family = $this->assertEventBelongsToActiveFamily($request, $event);
        $action = (string) $request->input('action', 'add');

        try {
            if ($action === 'remove') {
                $participant = EventParticipant::query()
                    ->where('family_id', $family->id)
                    ->where('event_id', $event->id)
                    ->findOrFail((int) $request->input('participant_id'));

                $participantService->removeParticipant($event, $participant);

                return $this->respondParticipantAction($request, 'Participante retirado del evento.');
            }

            if ($action === 'confirm') {
                $participant = EventParticipant::query()
                    ->where('family_id', $family->id)
                    ->where('event_id', $event->id)
                    ->findOrFail((int) $request->input('participant_id'));

                $participantService->confirmParticipant($participant);

                return $this->respondParticipantAction($request, 'Participación confirmada.');
            }

            if ($action === 'generate_code') {
                $participant = EventParticipant::query()
                    ->where('family_id', $family->id)
                    ->where('event_id', $event->id)
                    ->findOrFail((int) $request->input('participant_id'));

                $generated = $accessCodeService->generateCodeForParticipant($participant, $request->user());

                return $this->respondParticipantAction(
                    $request,
                    "Código generado para {$participant->member?->full_name}: {$generated['plain_code']}",
                    ['plain_code' => $generated['plain_code']]
                );
            }

            if ($action === 'generate_all_codes') {
                $participants = EventParticipant::query()
                    ->where('family_id', $family->id)
                    ->where('event_id', $event->id)
                    ->with('activeAccessCode')
                    ->get();

                $count = 0;
                foreach ($participants as $participant) {
                    if ($participant->activeAccessCode === null || $request->boolean('force')) {
                        $accessCodeService->generateCodeForParticipant($participant, $request->user());
                        $count++;
                    }
                }

                return $this->respondParticipantAction($request, "Se generaron {$count} códigos personales de acceso.");
            }

            if ($action === 'revoke_code') {
                $participant = EventParticipant::query()
                    ->where('family_id', $family->id)
                    ->where('event_id', $event->id)
                    ->with('activeAccessCode')
                    ->findOrFail((int) $request->input('participant_id'));

                if ($participant->activeAccessCode !== null) {
                    $accessCodeService->revokeCode($participant->activeAccessCode, $request->user());
                }

                return $this->respondParticipantAction($request, 'Código de acceso revocado.');
            }

            if ($action === 'notify_whatsapp') {
                $participant = EventParticipant::query()
                    ->where('family_id', $family->id)
                    ->where('event_id', $event->id)
                    ->with(['event', 'member', 'activeAccessCode'])
                    ->findOrFail((int) $request->input('participant_id'));

                $notification = $notificationService->sendAccessCodeNotification($participant);

                return $this->respondParticipantAction(
                    $request,
                    "Notificación WhatsApp procesada (estado: {$notification->status}).",
                    ['notification_status' => $notification->status]
                );
            }

            // Default action: add single or multiple participants
            $memberIds = $request->input('member_ids', []);
            if (! is_array($memberIds)) {
                $memberIds = [];
            }

            if ($request->filled('family_member_id')) {
                $memberIds[] = (int) $request->input('family_member_id');
            }

            $memberIds = array_values(array_unique(array_map('intval', array_filter($memberIds))));

            if ($memberIds === []) {
                throw new InvalidArgumentException('Seleccione al menos un integrante familiar para agregar al evento.');
            }

            $status = (string) $request->input('status', ParticipantService::STATUS_CONFIRMED);
            $added = $participantService->syncParticipants($event, $memberIds, $status);

            if ($request->boolean('auto_generate_code', true)) {
                foreach ($added as $participant) {
                    if ($participant->activeAccessCode === null) {
                        $accessCodeService->generateCodeForParticipant($participant, $request->user());
                    }
                }
            }

            return $this->respondParticipantAction(
                $request,
                sprintf('Se incorporaron %d participante(s) al evento.', $added->count()),
                ['added_count' => $added->count()]
            );
        } catch (DomainException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return redirect()->back()->withErrors(['participants' => $exception->getMessage()]);
        }
    }

    /**
     * Remove a participant from the event (blocked if draw is already executed).
     */
    public function removeParticipant(
        Request $request,
        Event $event,
        EventParticipant $participant,
        ParticipantService $participantService,
    ): RedirectResponse|JsonResponse {
        $this->assertEventBelongsToActiveFamily($request, $event);

        try {
            $participantService->removeParticipant($event, $participant);
        } catch (DomainException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return redirect()->back()->withErrors(['participants' => $exception->getMessage()]);
        }

        return $this->respondParticipantAction($request, 'Participante retirado del evento.');
    }

    /**
     * Confirm a pending participant.
     */
    public function confirmParticipant(
        Request $request,
        Event $event,
        EventParticipant $participant,
        ParticipantService $participantService,
    ): RedirectResponse|JsonResponse {
        $this->assertEventBelongsToActiveFamily($request, $event);

        try {
            $participantService->confirmParticipant($participant);
        } catch (DomainException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return redirect()->back()->withErrors(['participants' => $exception->getMessage()]);
        }

        return $this->respondParticipantAction($request, 'Participación confirmada.');
    }

    /**
     * Generate or regenerate a secret personal code for a participant.
     */
    public function generateCode(
        Request $request,
        Event $event,
        EventParticipant $participant,
        AccessCodeService $accessCodeService,
    ): RedirectResponse|JsonResponse {
        $this->assertEventBelongsToActiveFamily($request, $event);

        if ((int) $participant->event_id !== (int) $event->id) {
            abort(404);
        }

        $generated = $accessCodeService->generateCodeForParticipant($participant, $request->user());

        return $this->respondParticipantAction(
            $request,
            "Nuevo código generado para {$participant->member?->full_name}: {$generated['plain_code']}",
            ['plain_code' => $generated['plain_code']]
        );
    }

    /**
     * Revoke the active access code of a participant.
     */
    public function revokeCode(
        Request $request,
        Event $event,
        EventParticipant $participant,
        AccessCodeService $accessCodeService,
    ): RedirectResponse|JsonResponse {
        $this->assertEventBelongsToActiveFamily($request, $event);

        if ((int) $participant->event_id !== (int) $event->id) {
            abort(404);
        }

        /** @var FamilyAccessCode|null $activeCode */
        $activeCode = $participant->activeAccessCode;
        if ($activeCode !== null) {
            $accessCodeService->revokeCode($activeCode, $request->user());
        }

        return $this->respondParticipantAction($request, 'Código personal revocado.');
    }

    /**
     * Send or record a WhatsApp notification for a participant's access code.
     */
    public function notifyWhatsApp(
        Request $request,
        Event $event,
        EventParticipant $participant,
        NotificationService $notificationService,
    ): RedirectResponse|JsonResponse {
        $this->assertEventBelongsToActiveFamily($request, $event);

        if ((int) $participant->event_id !== (int) $event->id) {
            abort(404);
        }

        $notification = $notificationService->sendAccessCodeNotification($participant);

        return $this->respondParticipantAction(
            $request,
            "Notificación procesada para {$participant->member?->full_name} (Estado: {$notification->status}).",
            ['notification' => $notification]
        );
    }

    /**
     * Display the Event Restrictions & Real-Time Feasibility Simulator view.
     */
    public function restrictions(
        Request $request,
        Event $event,
        GiftDrawFeasibilityService $feasibilityService,
        EventService $eventService,
    ): View {
        $family = $this->assertEventBelongsToActiveFamily($request, $event);

        $confirmedParticipants = EventParticipant::query()
            ->where('family_id', $family->id)
            ->where('event_id', $event->id)
            ->where('status', ParticipantService::STATUS_CONFIRMED)
            ->with('member')
            ->orderBy('family_member_id')
            ->get();

        $membersById = $confirmedParticipants
            ->mapWithKeys(fn (EventParticipant $p) => [$p->family_member_id => $p->member])
            ->filter();

        $customRestrictions = EventRestriction::query()
            ->where('family_id', $family->id)
            ->where('event_id', $event->id)
            ->where('rule_type', 'custom_pair')
            ->where('is_exception', false)
            ->with(['giverMember', 'receiverMember'])
            ->get();

        $exceptionRestrictions = EventRestriction::query()
            ->where('family_id', $family->id)
            ->where('event_id', $event->id)
            ->where('is_exception', true)
            ->with(['giverMember', 'receiverMember'])
            ->get();

        $restrictionSettings = array_merge(
            $eventService->getDefaultRestrictionSettings(),
            is_array($event->restriction_settings) ? $event->restriction_settings : []
        );

        $feasibility = $feasibilityService->analyzeFeasibility($event);

        return view('admin.events.restrictions', [
            'family' => $family,
            'event' => $event->load('activeDraw'),
            'confirmedParticipants' => $confirmedParticipants,
            'membersById' => $membersById,
            'restrictionSettings' => $restrictionSettings,
            'customRestrictions' => $customRestrictions,
            'exceptionRestrictions' => $exceptionRestrictions,
            'feasibility' => $feasibility,
        ]);
    }

    /**
     * Synchronize family restriction toggles, custom blocked pairs, and authorized exceptions.
     */
    public function syncRestrictions(
        Request $request,
        Event $event,
        EventService $eventService,
        GiftDrawFeasibilityService $feasibilityService,
    ): RedirectResponse|JsonResponse {
        $family = $this->assertEventBelongsToActiveFamily($request, $event);
        $action = (string) $request->input('action', 'sync');

        $currentSettings = array_merge(
            $eventService->getDefaultRestrictionSettings(),
            is_array($event->restriction_settings) ? $event->restriction_settings : []
        );

        $existingCustomPairs = EventRestriction::query()
            ->where('family_id', $family->id)
            ->where('event_id', $event->id)
            ->where('rule_type', 'custom_pair')
            ->where('is_exception', false)
            ->get()
            ->map(fn (EventRestriction $r): array => [
                'giver_member_id' => (int) $r->giver_member_id,
                'receiver_member_id' => (int) $r->receiver_member_id,
                'is_bidirectional' => (bool) $r->is_bidirectional,
                'reason' => $r->reason,
            ])->values()->all();

        $existingExceptionPairs = EventRestriction::query()
            ->where('family_id', $family->id)
            ->where('event_id', $event->id)
            ->where('is_exception', true)
            ->get()
            ->map(fn (EventRestriction $r): array => [
                'giver_member_id' => (int) $r->giver_member_id,
                'receiver_member_id' => (int) $r->receiver_member_id,
                'is_bidirectional' => (bool) $r->is_bidirectional,
                'reason' => $r->reason,
            ])->values()->all();

        try {
            if ($action === 'add_custom_pair') {
                $validated = $request->validate([
                    'giver_member_id' => ['required', 'integer'],
                    'receiver_member_id' => ['required', 'integer', 'different:giver_member_id'],
                    'is_bidirectional' => ['nullable', 'boolean'],
                    'reason' => ['nullable', 'string', 'max:255'],
                ]);

                $existingCustomPairs[] = [
                    'giver_member_id' => (int) $validated['giver_member_id'],
                    'receiver_member_id' => (int) $validated['receiver_member_id'],
                    'is_bidirectional' => $request->boolean('is_bidirectional', true),
                    'reason' => $validated['reason'] ?? 'Restricción individual configurada para el evento.',
                ];

                $eventService->syncEventRestrictions(
                    $event,
                    $currentSettings,
                    $existingCustomPairs,
                    $existingExceptionPairs,
                    $request->user()?->id
                );
            } elseif ($action === 'add_exception_pair') {
                $validated = $request->validate([
                    'giver_member_id' => ['required', 'integer'],
                    'receiver_member_id' => ['required', 'integer', 'different:giver_member_id'],
                    'is_bidirectional' => ['nullable', 'boolean'],
                    'reason' => ['nullable', 'string', 'max:255'],
                ]);

                $existingExceptionPairs[] = [
                    'giver_member_id' => (int) $validated['giver_member_id'],
                    'receiver_member_id' => (int) $validated['receiver_member_id'],
                    'is_bidirectional' => $request->boolean('is_bidirectional', true),
                    'reason' => $validated['reason'] ?? 'Excepción autorizada por el administrador.',
                ];

                $eventService->syncEventRestrictions(
                    $event,
                    $currentSettings,
                    $existingCustomPairs,
                    $existingExceptionPairs,
                    $request->user()?->id
                );
            } elseif ($action === 'remove_restriction') {
                $restrictionId = (int) $request->input('restriction_id');
                EventRestriction::query()
                    ->where('family_id', $family->id)
                    ->where('event_id', $event->id)
                    ->whereKey($restrictionId)
                    ->delete();
            } else {
                $incomingSettings = is_array($request->input('restriction_settings'))
                    ? $request->input('restriction_settings')
                    : [
                        'forbid_parent_child' => $request->boolean('forbid_parent_child'),
                        'forbid_spouses' => $request->boolean('forbid_spouses'),
                        'forbid_siblings' => $request->boolean('forbid_siblings'),
                        'forbid_grandparent_grandchild' => $request->boolean('forbid_grandparent_grandchild'),
                        'forbid_uncle_nephew' => $request->boolean('forbid_uncle_nephew'),
                        'forbid_in_laws' => $request->boolean('forbid_in_laws'),
                        'forbid_cousins' => $request->boolean('forbid_cousins'),
                        'forbid_repeat_previous_year' => $request->boolean('forbid_repeat_previous_year'),
                    ];

                $customPairs = is_array($request->input('custom_pairs'))
                    ? $request->input('custom_pairs')
                    : $existingCustomPairs;

                $exceptionPairs = is_array($request->input('exception_pairs'))
                    ? $request->input('exception_pairs')
                    : $existingExceptionPairs;

                $eventService->syncEventRestrictions(
                    $event,
                    $incomingSettings,
                    $customPairs,
                    $exceptionPairs,
                    $request->user()?->id
                );
            }
        } catch (DomainException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return redirect()->back()->withErrors(['restrictions' => $exception->getMessage()]);
        }

        $updatedFeasibility = $feasibilityService->analyzeFeasibility($event->fresh());

        if ($request->expectsJson()) {
            return response()->json([
                'synced' => true,
                'feasibility' => $updatedFeasibility,
            ]);
        }

        return redirect()->route('admin.events.restrictions', $event)
            ->with('status', 'Reglas y restricciones del sorteo actualizadas y validadas en tiempo real.');
    }

    /**
     * Display the Intelligent Draw Execution Center for an event.
     */
    public function draw(
        Request $request,
        Event $event,
        GiftDrawFeasibilityService $feasibilityService,
        ParticipantService $participantService,
    ): View {
        $family = $this->assertEventBelongsToActiveFamily($request, $event);

        $feasibility = $feasibilityService->analyzeFeasibility($event);
        $participationStats = $participantService->getParticipationStats($event);

        $confirmedParticipants = EventParticipant::query()
            ->where('family_id', $family->id)
            ->where('event_id', $event->id)
            ->where('status', ParticipantService::STATUS_CONFIRMED)
            ->with('member')
            ->orderBy('family_member_id')
            ->get();

        $membersById = $confirmedParticipants
            ->mapWithKeys(fn (EventParticipant $p) => [$p->family_member_id => $p->member])
            ->filter();

        $drawsHistory = Draw::query()
            ->where('family_id', $family->id)
            ->where('event_id', $event->id)
            ->with(['executor', 'annuller'])
            ->orderByDesc('version_number')
            ->get();

        return view('admin.events.draw', [
            'family' => $family,
            'event' => $event->load(['activeDraw', 'drawAuditLogs.user']),
            'feasibility' => $feasibility,
            'participationStats' => $participationStats,
            'confirmedParticipants' => $confirmedParticipants,
            'membersById' => $membersById,
            'drawsHistory' => $drawsHistory,
        ]);
    }

    /**
     * Execute the Secret Santa draw for an event via GiftDrawService.
     */
    public function executeDraw(
        Request $request,
        Event $event,
        GiftDrawService $giftDrawService,
        NotificationService $notificationService,
    ): RedirectResponse|JsonResponse {
        $this->assertEventBelongsToActiveFamily($request, $event);

        try {
            $draw = $giftDrawService->executeDraw($event, $request->user());

            if ($request->boolean('notify_participants')) {
                $notificationService->notifyAllParticipantsDrawReady($event);
            }
        } catch (ImpossibleDrawException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'feasible' => false,
                    'message' => $exception->getMessage(),
                    'conflicts' => $exception->getConflicts(),
                    'recommendations' => $exception->getRecommendations(),
                    'feasibility' => $exception->getFeasibilityReport(),
                ], 422);
            }

            return redirect()->route('admin.events.draw', $event)
                ->withErrors(['draw' => $exception->getMessage()])
                ->with('draw_conflicts', $exception->getConflicts())
                ->with('draw_recommendations', $exception->getRecommendations());
        } catch (DomainException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 422);
            }

            return redirect()->route('admin.events.draw', $event)
                ->withErrors(['draw' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'executed' => true,
                'draw' => $draw,
            ]);
        }

        return redirect()->route('admin.events.results', $event)
            ->with('status', "¡Sorteo Inteligente ejecutado con éxito! Versión #{$draw->version_number} verificada criptográficamente.");
    }

    /**
     * Formally annul an active draw with an audited administrative reason.
     */
    public function annulDraw(
        Request $request,
        Event $event,
        GiftDrawService $giftDrawService,
    ): RedirectResponse|JsonResponse {
        $family = $this->assertEventBelongsToActiveFamily($request, $event);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'draw_id' => ['nullable', 'integer'],
        ]);

        $draw = ! empty($validated['draw_id'])
            ? Draw::query()->where('family_id', $family->id)->where('event_id', $event->id)->findOrFail((int) $validated['draw_id'])
            : $event->activeDraw;

        if ($draw === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'No existe un sorteo activo para anular.'], 422);
            }

            return redirect()->back()->withErrors(['draw' => 'No existe un sorteo activo para anular.']);
        }

        try {
            $annulled = $giftDrawService->annulDraw($draw, $request->user(), $validated['reason']);
        } catch (DomainException|InvalidArgumentException $exception) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $exception->getMessage()], 422);
            }

            return redirect()->back()->withErrors(['draw' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'annulled' => true,
                'draw' => $annulled,
            ]);
        }

        return redirect()->route('admin.events.draw', $event)
            ->with('status', "El sorteo versión #{$annulled->version_number} ha sido anulado formalmente y registrado en auditoría.");
    }

    /**
     * Display the Authorized Admin Results & Audit Verification View for an event.
     */
    public function results(
        Request $request,
        Event $event,
        ParticipantService $participantService,
        NotificationService $notificationService,
    ): View {
        $family = $this->assertEventBelongsToActiveFamily($request, $event);

        $activeDraw = $event->activeDraw()
            ->with([
                'executor',
                'assignments.event',
                'assignments.giverMember',
                'assignments.receiverMember',
                'assignments.giverParticipant.wishlist.items',
                'assignments.receiverParticipant.wishlist.items',
            ])
            ->first();

        $allDraws = Draw::query()
            ->where('family_id', $family->id)
            ->where('event_id', $event->id)
            ->with(['executor', 'annuller'])
            ->orderByDesc('version_number')
            ->get();

        $participationStats = $participantService->getParticipationStats($event);

        $resultMessages = [];
        $resultWhatsappUrls = [];

        if ($activeDraw !== null) {
            foreach ($activeDraw->assignments as $assignment) {
                $assignment->setRelation('event', $event);
                $resultMessages[$assignment->id] = $notificationService->buildIndividualResultMessage($assignment);
                $resultWhatsappUrls[$assignment->id] = $notificationService->getManualAssignmentResultShareUrl($assignment);
            }
        }

        return view('admin.events.results', [
            'family' => $family,
            'event' => $event,
            'activeDraw' => $activeDraw,
            'allDraws' => $allDraws,
            'participationStats' => $participationStats,
            'resultMessages' => $resultMessages,
            'resultWhatsappUrls' => $resultWhatsappUrls,
        ]);
    }

    /**
     * Display the historical archive of family Secret Santa draws with year-over-year comparison.
     */
    public function history(Request $request): View
    {
        $family = $this->resolveActiveFamily($request);
        $selectedYear = $request->filled('year') ? (string) $request->input('year') : null;

        $allEvents = Event::query()
            ->where('family_id', $family->id)
            ->with([
                'giftBudget',
                'draws.executor',
                'draws.assignments.giverMember',
                'draws.assignments.receiverMember',
                'activeDraw.executor',
                'activeDraw.assignments.giverMember',
                'activeDraw.assignments.receiverMember',
            ])
            ->withCount([
                'participants',
                'participants as confirmed_participants_count' => fn ($q) => $q->where('status', ParticipantService::STATUS_CONFIRMED),
            ])
            ->orderByDesc('celebration_date')
            ->orderByDesc('id')
            ->get();

        $eventYears = [];
        $comparisons = [];
        $totalRepeats = 0;

        foreach ($allEvents as $index => $event) {
            $year = (string) ($event->celebration_date?->format('Y') ?? $event->created_at?->format('Y') ?? 'Sin año');
            $eventYears[$event->id] = $year;

            $completedDraw = $event->activeDraw
                ?? $event->draws->where('status', 'completed')->sortByDesc('version_number')->first();

            if ($completedDraw === null) {
                $comparisons[$event->id] = [
                    'has_draw' => false,
                    'has_previous' => false,
                    'previous_event_name' => null,
                    'previous_event_year' => null,
                    'repeated_count' => 0,
                    'repeated_assignment_ids' => [],
                ];

                continue;
            }

            $previousEvent = null;
            $previousDraw = null;

            for ($j = $index + 1; $j < $allEvents->count(); $j++) {
                $candidateEvent = $allEvents[$j];
                $candidateDraw = $candidateEvent->activeDraw
                    ?? $candidateEvent->draws->where('status', 'completed')->sortByDesc('version_number')->first();

                if ($candidateDraw !== null) {
                    $previousEvent = $candidateEvent;
                    $previousDraw = $candidateDraw;
                    break;
                }
            }

            if ($previousDraw === null || $previousEvent === null) {
                $comparisons[$event->id] = [
                    'has_draw' => true,
                    'has_previous' => false,
                    'previous_event_name' => null,
                    'previous_event_year' => null,
                    'repeated_count' => 0,
                    'repeated_assignment_ids' => [],
                ];

                continue;
            }

            $previousPairs = [];
            foreach ($previousDraw->assignments as $prevAssignment) {
                $previousPairs[(int) $prevAssignment->giver_member_id] = (int) $prevAssignment->receiver_member_id;
            }

            $repeatedAssignmentIds = [];
            foreach ($completedDraw->assignments as $assignment) {
                $giverId = (int) $assignment->giver_member_id;
                $receiverId = (int) $assignment->receiver_member_id;

                if (isset($previousPairs[$giverId]) && $previousPairs[$giverId] === $receiverId) {
                    $repeatedAssignmentIds[$assignment->id] = true;
                }
            }

            $repeatedCount = count($repeatedAssignmentIds);
            $totalRepeats += $repeatedCount;

            $comparisons[$event->id] = [
                'has_draw' => true,
                'has_previous' => true,
                'previous_event_name' => $previousEvent->name,
                'previous_event_year' => $previousEvent->celebration_date?->format('Y') ?? $previousEvent->created_at?->format('Y'),
                'repeated_count' => $repeatedCount,
                'repeated_assignment_ids' => $repeatedAssignmentIds,
            ];
        }

        $availableYears = collect($eventYears)
            ->filter(fn (string $year): bool => $year !== 'Sin año')
            ->unique()
            ->values();

        $events = $selectedYear !== null
            ? $allEvents->filter(fn (Event $event): bool => ($eventYears[$event->id] ?? '') === $selectedYear)->values()
            : $allEvents;

        $completedDrawsCount = $allEvents->filter(
            fn (Event $event): bool => ($comparisons[$event->id]['has_draw'] ?? false) === true
        )->count();

        $summary = [
            'total_events' => $allEvents->count(),
            'completed_draws' => $completedDrawsCount,
            'total_participations' => (int) $allEvents->sum('participants_count'),
            'total_repeats' => $totalRepeats,
        ];

        return view('admin.events.history', [
            'family' => $family,
            'events' => $events,
            'eventYears' => $eventYears,
            'comparisons' => $comparisons,
            'availableYears' => $availableYears,
            'selectedYear' => $selectedYear,
            'summary' => $summary,
        ]);
    }

    /**
     * Reset an event's draw after explicit 'reseteo' keyword confirmation.
     */
    public function resetDraw(
        Request $request,
        Event $event,
        GiftDrawService $giftDrawService,
        AuditService $auditService,
    ): RedirectResponse {
        $family = $this->assertEventBelongsToActiveFamily($request, $event);

        $confirmation = mb_strtolower(trim((string) $request->input('confirmation', '')));
        if ($confirmation !== 'reseteo') {
            return redirect()->back()->withErrors([
                'reset' => 'Para resetear el sorteo debes escribir exactamente la palabra "reseteo".',
            ]);
        }

        if ($event->activeDraw !== null) {
            $giftDrawService->annulDraw(
                $event->activeDraw,
                $request->user(),
                'Reseteo manual confirmado por el administrador.'
            );
        }

        EventParticipant::query()
            ->where('family_id', $family->id)
            ->where('event_id', $event->id)
            ->update([
                'has_revealed' => false,
                'first_revealed_at' => null,
                'reveal_count' => 0,
            ]);

        $restrictionSettings = array_merge(
            is_array($event->restriction_settings) ? $event->restriction_settings : [],
            [
                'forbid_parent_child' => true,
                'forbid_spouses' => true,
                'forbid_siblings' => true,
                'forbid_grandparent_grandchild' => true,
                'forbid_uncle_nephew' => true,
                'forbid_in_laws' => true,
            ]
        );

        $event->update([
            'status' => EventService::STATUS_READY,
            'is_locked' => false,
            'restriction_settings' => $restrictionSettings,
        ]);

        $auditService->log(
            action: 'draw.reset',
            auditable: $event,
            newValues: ['status' => EventService::STATUS_READY],
            familyId: $family->id,
            userId: $request->user()?->id,
        );

        return redirect()->route('admin.events')
            ->with('status', "El sorteo de \"{$event->name}\" fue reseteado correctamente. Ya puedes volver a sortear.");
    }

    /**
     * Export the active draw assignments as an Excel (.xlsx) file.
     */
    public function exportResultsExcel(
        Request $request,
        Event $event,
        FamilyMemberExcelService $excelService,
    ): BinaryFileResponse|RedirectResponse {
        $this->assertEventBelongsToActiveFamily($request, $event);

        $activeDraw = $event->activeDraw()
            ->with(['assignments.giverMember', 'assignments.receiverMember'])
            ->first();

        if ($activeDraw === null) {
            return redirect()->route('admin.events.results', $event)
                ->withErrors(['results' => 'No hay un sorteo activo para exportar a Excel.']);
        }

        $filePath = $excelService->exportDrawResultsToXlsx($event, $activeDraw);
        $fileName = 'resultados-'.Str::slug($event->name ?: 'sorteo').'-v'.$activeDraw->version_number.'.xlsx';

        return response()->download(
            $filePath,
            $fileName,
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    /**
     * Render a print-ready Christmas PDF view of the active draw assignments.
     */
    public function exportResultsPdf(Request $request, Event $event): View|RedirectResponse
    {
        $family = $this->assertEventBelongsToActiveFamily($request, $event);

        $activeDraw = $event->activeDraw()
            ->with(['assignments.giverMember', 'assignments.receiverMember'])
            ->first();

        if ($activeDraw === null) {
            return redirect()->route('admin.events.results', $event)
                ->withErrors(['results' => 'No hay un sorteo activo para generar el PDF.']);
        }

        return view('admin.events.results-pdf', [
            'family' => $family,
            'event' => $event,
            'activeDraw' => $activeDraw,
        ]);
    }

    /**
     * Verify that the route-bound event belongs to the active family tenant.
     */
    protected function assertEventBelongsToActiveFamily(Request $request, Event $event)
    {
        $family = $this->resolveActiveFamily($request);

        if ((int) $event->family_id !== (int) $family->id) {
            abort(403, 'Este evento pertenece a otra familia.');
        }

        return $family;
    }

    /**
     * Helper to return either a JSON response or redirect response for participant actions.
     *
     * @param  array<string, mixed>  $extra
     */
    protected function respondParticipantAction(
        Request $request,
        string $message,
        array $extra = [],
    ): RedirectResponse|JsonResponse {
        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'ok' => true,
                'message' => $message,
            ], $extra));
        }

        return redirect()->back()->with('status', $message);
    }
}
