<?php

namespace App\Services;

use App\Models\DrawAssignment;
use App\Models\Event;
use App\Models\SecretMessage;
use App\Models\User;
use DomainException;
use InvalidArgumentException;

class SecretMessageService
{
    public const DIRECTION_GIVER_TO_RECEIVER = 'giver_to_receiver';

    public const DIRECTION_RECEIVER_TO_GIVER = 'receiver_to_giver';

    public const MODERATION_APPROVED = 'approved';

    public const MODERATION_FLAGGED = 'flagged';

    public const MODERATION_HIDDEN = 'hidden';

    public function __construct(
        protected AuditService $auditService,
    ) {}

    /**
     * Send an anonymous secret message between a Secret Santa giver and their assigned recipient.
     * Automatically resolves the counterpart from the active DrawAssignment so the Secret Santa's
     * identity is never required or exposed.
     */
    public function sendMessage(
        Event $event,
        int $senderMemberId,
        string $direction,
        string $messageText,
    ): SecretMessage {
        if (! in_array($direction, [self::DIRECTION_GIVER_TO_RECEIVER, self::DIRECTION_RECEIVER_TO_GIVER], true)) {
            throw new InvalidArgumentException("Dirección de mensaje inválido: {$direction}");
        }

        $cleanedMessage = trim(strip_tags($messageText));
        if ($cleanedMessage === '') {
            throw new InvalidArgumentException('El contenido del mensaje secreto no puede estar vacío.');
        }

        if (mb_strlen($cleanedMessage) > 1000) {
            throw new InvalidArgumentException('El mensaje secreto no puede exceder los 1000 caracteres.');
        }

        $activeDraw = $event->activeDraw()->first();
        if ($activeDraw === null) {
            throw new DomainException('No existe un sorteo activo en este evento para enviar mensajes secretos.');
        }

        if ($direction === self::DIRECTION_GIVER_TO_RECEIVER) {
            /** @var DrawAssignment|null $assignment */
            $assignment = DrawAssignment::query()
                ->where('family_id', $event->family_id)
                ->where('event_id', $event->id)
                ->where('draw_id', $activeDraw->id)
                ->where('giver_member_id', $senderMemberId)
                ->first();

            if ($assignment === null) {
                throw new DomainException('No se encontró una asignación activa donde usted figure como Amigo Secreto.');
            }

            $recipientMemberId = (int) $assignment->receiver_member_id;
            $senderAlias = 'Tu Amigo Secreto';
        } else {
            /** @var DrawAssignment|null $assignment */
            $assignment = DrawAssignment::query()
                ->where('family_id', $event->family_id)
                ->where('event_id', $event->id)
                ->where('draw_id', $activeDraw->id)
                ->where('receiver_member_id', $senderMemberId)
                ->first();

            if ($assignment === null) {
                throw new DomainException('No se encontró una asignación activa para responder a su Amigo Secreto.');
            }

            $recipientMemberId = (int) $assignment->giver_member_id;
            $senderAlias = 'Tu Amigo Asignado';
        }

        return SecretMessage::create([
            'family_id' => $event->family_id,
            'event_id' => $event->id,
            'draw_assignment_id' => $assignment->id,
            'sender_member_id' => $senderMemberId,
            'recipient_member_id' => $recipientMemberId,
            'direction' => $direction,
            'sender_alias' => $senderAlias,
            'message' => $cleanedMessage,
            'is_read' => false,
            'read_at' => null,
            'is_flagged' => false,
            'moderation_status' => self::MODERATION_APPROVED,
        ]);
    }

    /**
     * Retrieve the sanitized secret conversations for a participant in an event,
     * ensuring `sender_member_id` and `recipient_member_id` never leak the Secret Santa's identity.
     *
     * @return array{
     *     messages: array<int, array<string, mixed>>,
     *     with_my_recipient: array<int, array<string, mixed>>,
     *     with_my_secret_santa: array<int, array<string, mixed>>,
     *     unread_total: int,
     *     unread_from_recipient: int,
     *     unread_from_secret_santa: int
     * }
     */
    public function getConversationForParticipant(Event $event, int $memberId): array
    {
        $activeDraw = $event->activeDraw()->first();
        if ($activeDraw === null) {
            return [
                'messages' => [],
                'with_my_recipient' => [],
                'with_my_secret_santa' => [],
                'unread_total' => 0,
                'unread_from_recipient' => 0,
                'unread_from_secret_santa' => 0,
            ];
        }

        $asGiverAssignment = DrawAssignment::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->where('draw_id', $activeDraw->id)
            ->where('giver_member_id', $memberId)
            ->first();

        $asReceiverAssignment = DrawAssignment::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->where('draw_id', $activeDraw->id)
            ->where('receiver_member_id', $memberId)
            ->first();

        $assignmentIds = array_values(array_filter([
            $asGiverAssignment?->id,
            $asReceiverAssignment?->id,
        ]));

        if ($assignmentIds === []) {
            return [
                'messages' => [],
                'with_my_recipient' => [],
                'with_my_secret_santa' => [],
                'unread_total' => 0,
                'unread_from_recipient' => 0,
                'unread_from_secret_santa' => 0,
            ];
        }

        $rawMessages = SecretMessage::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->whereIn('draw_assignment_id', $assignmentIds)
            ->where('moderation_status', '!=', self::MODERATION_HIDDEN)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $sanitizedAll = [];
        $withMyRecipient = [];
        $withMySecretSanta = [];
        $unreadFromRecipient = 0;
        $unreadFromSecretSanta = 0;

        foreach ($rawMessages as $msg) {
            $isSentByMe = (int) $msg->sender_member_id === $memberId;
            $isSecretSantaThread = $asReceiverAssignment !== null && (int) $msg->draw_assignment_id === (int) $asReceiverAssignment->id;

            // Never expose the Secret Santa's member ID when viewing messages in the Secret Santa thread
            $safeSenderMemberId = $isSentByMe
                ? $memberId
                : ($isSecretSantaThread ? null : (int) $msg->sender_member_id);

            $safeRecipientMemberId = ! $isSentByMe
                ? $memberId
                : ($isSecretSantaThread ? null : (int) $msg->recipient_member_id);

            $entry = [
                'id' => $msg->id,
                'direction' => $msg->direction,
                'thread' => $isSecretSantaThread ? 'with_my_secret_santa' : 'with_my_recipient',
                'is_mine' => $isSentByMe,
                'sender_member_id' => $safeSenderMemberId,
                'recipient_member_id' => $safeRecipientMemberId,
                'sender_alias' => $isSentByMe ? 'Tú' : $msg->sender_alias,
                'message' => $msg->message,
                'is_read' => (bool) $msg->is_read,
                'read_at' => $msg->read_at?->toIso8601String(),
                'created_at' => $msg->created_at?->toIso8601String(),
            ];

            $sanitizedAll[] = $entry;

            if ($isSecretSantaThread) {
                $withMySecretSanta[] = $entry;
                if (! $isSentByMe && ! $msg->is_read) {
                    $unreadFromSecretSanta++;
                }
            } else {
                $withMyRecipient[] = $entry;
                if (! $isSentByMe && ! $msg->is_read) {
                    $unreadFromRecipient++;
                }
            }
        }

        return [
            'messages' => $sanitizedAll,
            'with_my_recipient' => $withMyRecipient,
            'with_my_secret_santa' => $withMySecretSanta,
            'unread_total' => $unreadFromRecipient + $unreadFromSecretSanta,
            'unread_from_recipient' => $unreadFromRecipient,
            'unread_from_secret_santa' => $unreadFromSecretSanta,
        ];
    }

    /**
     * Mark all unread secret messages addressed to `$recipientMemberId` in `$event` as read.
     */
    public function markAsRead(Event $event, int $recipientMemberId): int
    {
        return SecretMessage::query()
            ->where('family_id', $event->family_id)
            ->where('event_id', $event->id)
            ->where('recipient_member_id', $recipientMemberId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Moderate a secret message without leaking assignment identities in audit logs.
     */
    public function moderateMessage(
        SecretMessage $message,
        string $status,
        ?User $admin = null,
    ): SecretMessage {
        if (! in_array($status, [self::MODERATION_APPROVED, self::MODERATION_FLAGGED, self::MODERATION_HIDDEN], true)) {
            throw new InvalidArgumentException("Estado de moderación inválido: {$status}");
        }

        $oldStatus = $message->moderation_status;

        $message->update([
            'moderation_status' => $status,
            'is_flagged' => in_array($status, [self::MODERATION_FLAGGED, self::MODERATION_HIDDEN], true),
        ]);

        $this->auditService->log(
            action: 'secret_message.moderated',
            auditable: $message,
            oldValues: ['moderation_status' => $oldStatus],
            newValues: ['moderation_status' => $status],
            familyId: $message->family_id,
            userId: $admin?->id,
        );

        return $message->refresh();
    }
}
