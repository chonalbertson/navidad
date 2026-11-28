<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventNotification;
use App\Models\FamilyMember;
use Illuminate\Support\Facades\Http;
use Throwable;

class WhatsAppService
{
    public const STATUS_SENT = 'sent';

    public const STATUS_FAILED = 'failed';

    public const STATUS_DISABLED = 'disabled';

    public const STATUS_PENDING = 'pending';

    /**
     * Check whether automatic WhatsApp Cloud API integration is enabled and properly configured.
     */
    public function isConfigured(): bool
    {
        return (bool) config('services.whatsapp.enabled', false)
            && ! empty(config('services.whatsapp.phone_number_id'))
            && ! empty(config('services.whatsapp.access_token'));
    }

    /**
     * Normalize a phone number to international E.164 digits (defaulting 9-digit Peruvian mobile numbers to +51).
     */
    public function normalizePhone(?string $phone): string
    {
        $digits = (string) preg_replace('/\D+/', '', (string) $phone);

        if (strlen($digits) === 9 && str_starts_with($digits, '9')) {
            return '51'.$digits;
        }

        return $digits;
    }

    /**
     * Build a direct `wa.me` share URL for manual sending by a family administrator.
     * Never includes Secret Santa assignment recipient names.
     */
    public function buildManualShareLink(?string $phone, string $messageText): string
    {
        $normalizedPhone = $this->normalizePhone($phone);
        $encodedMessage = rawurlencode($messageText);

        if ($normalizedPhone !== '') {
            return "https://wa.me/{$normalizedPhone}?text={$encodedMessage}";
        }

        return "https://wa.me/?text={$encodedMessage}";
    }

    /**
     * Send a text message via WhatsApp Cloud API and persist the EventNotification record.
     * Never fakes a sent status when integration is disabled or unconfigured.
     */
    public function sendTextMessage(
        Event $event,
        FamilyMember $member,
        string $notificationType,
        string $messageBody,
        ?string $templateName = null,
    ): EventNotification {
        $recipientPhone = $this->normalizePhone($member->phone);

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $recipientPhone,
            'type' => 'text',
            'text' => [
                'preview_url' => false,
                'body' => $messageBody,
            ],
        ];

        if ($recipientPhone === '') {
            return EventNotification::create([
                'family_id' => $event->family_id,
                'event_id' => $event->id,
                'family_member_id' => $member->id,
                'channel' => 'whatsapp',
                'notification_type' => $notificationType,
                'recipient_phone' => null,
                'template_name' => $templateName,
                'payload' => $payload,
                'status' => self::STATUS_FAILED,
                'error_message' => 'El integrante no tiene un número de teléfono registrado.',
            ]);
        }

        if (! $this->isConfigured()) {
            return EventNotification::create([
                'family_id' => $event->family_id,
                'event_id' => $event->id,
                'family_member_id' => $member->id,
                'channel' => 'whatsapp',
                'notification_type' => $notificationType,
                'recipient_phone' => $recipientPhone,
                'template_name' => $templateName,
                'payload' => $payload,
                'status' => self::STATUS_DISABLED,
                'error_message' => 'La integración automática con WhatsApp Cloud API está deshabilitada o no cuenta con credenciales configuradas.',
            ]);
        }

        $apiUrl = rtrim((string) config('services.whatsapp.api_url', 'https://graph.facebook.com/v20.0'), '/');
        $phoneNumberId = (string) config('services.whatsapp.phone_number_id');
        $accessToken = (string) config('services.whatsapp.access_token');
        $endpoint = "{$apiUrl}/{$phoneNumberId}/messages";

        try {
            $response = Http::withToken($accessToken)
                ->timeout(15)
                ->acceptJson()
                ->post($endpoint, $payload);

            if ($response->successful()) {
                $data = $response->json();
                $externalId = $data['messages'][0]['id'] ?? null;

                return EventNotification::create([
                    'family_id' => $event->family_id,
                    'event_id' => $event->id,
                    'family_member_id' => $member->id,
                    'channel' => 'whatsapp',
                    'notification_type' => $notificationType,
                    'recipient_phone' => $recipientPhone,
                    'template_name' => $templateName,
                    'payload' => $payload,
                    'status' => self::STATUS_SENT,
                    'external_message_id' => is_string($externalId) ? $externalId : null,
                    'sent_at' => now(),
                ]);
            }

            return EventNotification::create([
                'family_id' => $event->family_id,
                'event_id' => $event->id,
                'family_member_id' => $member->id,
                'channel' => 'whatsapp',
                'notification_type' => $notificationType,
                'recipient_phone' => $recipientPhone,
                'template_name' => $templateName,
                'payload' => $payload,
                'status' => self::STATUS_FAILED,
                'error_message' => substr($response->body(), 0, 500),
            ]);
        } catch (Throwable $exception) {
            return EventNotification::create([
                'family_id' => $event->family_id,
                'event_id' => $event->id,
                'family_member_id' => $member->id,
                'channel' => 'whatsapp',
                'notification_type' => $notificationType,
                'recipient_phone' => $recipientPhone,
                'template_name' => $templateName,
                'payload' => $payload,
                'status' => self::STATUS_FAILED,
                'error_message' => substr($exception->getMessage(), 0, 500),
            ]);
        }
    }
}
