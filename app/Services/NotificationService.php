<?php

namespace App\Services;

use App\Models\DrawAssignment;
use App\Models\Event;
use App\Models\EventNotification;
use App\Models\EventParticipant;
use App\Models\FamilyAccessCode;
use Illuminate\Support\Collection;

class NotificationService
{
    public const TYPE_INVITATION = 'invitation';

    public const TYPE_ACCESS_CODE = 'access_code';

    public const TYPE_DRAW_READY = 'draw_ready';

    public const TYPE_EVENT_REMINDER = 'event_reminder';

    public function __construct(
        protected WhatsAppService $whatsAppService,
        protected AccessCodeService $accessCodeService,
    ) {}

    /**
     * Send or prepare a personal access code notification for a participant.
     * Never exposes who the participant's assigned gift recipient is.
     */
    public function sendAccessCodeNotification(
        EventParticipant $participant,
        ?string $plainCode = null,
    ): EventNotification {
        $event = $participant->event;
        $member = $participant->member;

        if ($plainCode === null) {
            /** @var FamilyAccessCode|null $activeCode */
            $activeCode = $participant->activeAccessCode;
            $plainCode = $activeCode !== null
                ? $this->accessCodeService->getDecryptedCodeForAdmin($activeCode)
                : null;

            if ($plainCode === null) {
                $generated = $this->accessCodeService->generateCodeForParticipant($participant);
                $plainCode = $generated['plain_code'];
            }
        }

        $portalUrl = url('/portal/ingresar');
        $message = sprintf(
            "🎄 ¡Hola %s! Has sido invitado(a) al evento familiar \"%s\".\n\nTu código personal de acceso es: *%s*\n\nIngresa aquí para ver tu participación y tu lista de deseos: %s",
            $member->first_name,
            $event->name,
            $plainCode,
            $portalUrl
        );

        return $this->whatsAppService->sendTextMessage(
            event: $event,
            member: $member,
            notificationType: self::TYPE_ACCESS_CODE,
            messageBody: $message,
            templateName: 'family_access_code'
        );
    }

    /**
     * Notify a participant that the Secret Santa draw has been executed and is ready to reveal in the portal.
     * Strictly prohibits including any assignment or recipient identity in the message or payload.
     */
    public function sendDrawReadyNotification(EventParticipant $participant): EventNotification
    {
        $event = $participant->event;
        $member = $participant->member;
        $portalUrl = url('/portal/ingresar');

        $message = sprintf(
            "🎁 ¡Hola %s! El sorteo de Amigo Secreto para \"%s\" ya se realizó.\n\nIngresa al portal familiar con tu código personal para descubrir en privado a quién te tocó regalar: %s",
            $member->first_name,
            $event->name,
            $portalUrl
        );

        return $this->whatsAppService->sendTextMessage(
            event: $event,
            member: $member,
            notificationType: self::TYPE_DRAW_READY,
            messageBody: $message,
            templateName: 'draw_ready_alert'
        );
    }

    /**
     * Broadcast draw-ready notifications to all confirmed participants of an event.
     *
     * @return Collection<int, EventNotification>
     */
    public function notifyAllParticipantsDrawReady(Event $event): Collection
    {
        $participants = EventParticipant::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->where('status', ParticipantService::STATUS_CONFIRMED)
            ->with(['event', 'member'])
            ->get();

        $notifications = collect();

        foreach ($participants as $participant) {
            if ($participant->member !== null) {
                $notifications->push($this->sendDrawReadyNotification($participant));
            }
        }

        return $notifications;
    }

    /**
     * Build a manual WhatsApp share link for a participant's access code when Cloud API is disabled.
     */
    public function getManualAccessCodeShareUrl(EventParticipant $participant, string $plainCode): string
    {
        $event = $participant->event;
        $member = $participant->member;
        $portalUrl = url('/portal/ingresar');

        $message = sprintf(
            "🎄 ¡Hola %s! Tu código personal para el evento \"%s\" es: *%s*\nIngresa aquí: %s",
            $member?->first_name ?? 'Familia',
            $event->name,
            $plainCode,
            $portalUrl
        );

        return $this->whatsAppService->buildManualShareLink($member?->phone, $message);
    }

    /**
     * Build the individual Secret Santa assignment message for manual WhatsApp delivery.
     */
    public function buildIndividualResultMessage(DrawAssignment $assignment): string
    {
        $assignment->loadMissing(['event', 'receiverMember']);

        $event = $assignment->event;
        $receiverName = $assignment->receiverMember?->full_name ?? "Integrante #{$assignment->receiver_member_id}";

        $currencyCode = strtoupper((string) ($event?->currency ?? 'PEN'));
        $currencySymbol = match ($currencyCode) {
            'PEN' => 'S/',
            'USD' => '$',
            'EUR' => '€',
            default => $currencyCode !== '' ? $currencyCode : 'PEN',
        };

        $minBudget = (float) ($event?->min_budget ?? 0);
        $maxBudget = (float) ($event?->max_budget ?? 0);
        $formattedMin = number_format($minBudget, 2, '.', '');
        $formattedMax = number_format($maxBudget, 2, '.', '');
        $budgetText = $formattedMin === $formattedMax
            ? $formattedMax
            : "{$formattedMin} - {$formattedMax}";

        $timezone = $event?->timezone ?: 'America/Lima';
        $dateText = $event?->celebration_date !== null
            ? $event->celebration_date->copy()->timezone($timezone)->format('d/m/Y H:i')
            : 'Por confirmar';

        return "¡Hola! 🎁\n\n"
            ."Ya se realizó el sorteo del intercambio familiar.\n\n"
            ."La persona a quien te corresponde regalar es:\n\n"
            ."*{$receiverName}*\n\n"
            ."Presupuesto: {$currencySymbol} {$budgetText}\n\n"
            ."Fecha del intercambio: {$dateText}\n\n"
            .'¡Prepara tu regalo y mantén la sorpresa! 🎄';
    }

    /**
     * Build a manual WhatsApp share link with the individual assignment result for the giver.
     */
    public function getManualAssignmentResultShareUrl(DrawAssignment $assignment): string
    {
        $assignment->loadMissing(['event', 'receiverMember', 'giverMember']);

        return $this->whatsAppService->buildManualShareLink(
            $assignment->giverMember?->phone,
            $this->buildIndividualResultMessage($assignment),
        );
    }
}
