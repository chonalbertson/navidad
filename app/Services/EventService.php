<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRestriction;
use App\Models\Family;
use App\Models\GiftBudget;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class EventService
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_OPEN = 'open';

    public const STATUS_READY = 'ready';

    public const STATUS_DRAWN = 'drawn';

    public const STATUS_CELEBRATING = 'celebrating';

    public const STATUS_FINISHED = 'finished';

    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @var array<int, string>
     */
    public const VALID_STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_OPEN,
        self::STATUS_READY,
        self::STATUS_DRAWN,
        self::STATUS_CELEBRATING,
        self::STATUS_FINISHED,
        self::STATUS_CANCELLED,
    ];

    public function __construct(
        protected AuditService $auditService,
    ) {}

    /**
     * Default restriction settings for any new event.
     *
     * @return array<string, bool>
     */
    public function getDefaultRestrictionSettings(): array
    {
        return [
            'forbid_parent_child' => true,
            'forbid_spouses' => true,
            'forbid_siblings' => true,
            'forbid_grandparent_grandchild' => true,
            'forbid_uncle_nephew' => true,
            'forbid_in_laws' => true,
            'forbid_cousins' => false,
            'forbid_repeat_previous_year' => true,
        ];
    }

    /**
     * Create a new family event with default family restrictions and gift budget.
     *
     * @param  array<string, mixed>  $data
     */
    public function createEvent(Family $family, array $data, ?int $userId = null): Event
    {
        $minBudget = (float) ($data['min_budget'] ?? 0);
        $maxBudget = (float) ($data['max_budget'] ?? 100);
        $rawCurrency = $data['currency'] ?? $family->currency ?? 'PEN';
        $currency = is_string($rawCurrency) && trim($rawCurrency) !== ''
            ? strtoupper(trim($rawCurrency))
            : 'PEN';

        if ($minBudget < 0 || $maxBudget < $minBudget) {
            throw new InvalidArgumentException('El presupuesto mínimo no puede ser negativo ni mayor que el presupuesto máximo.');
        }

        $restrictionSettings = array_merge(
            $this->getDefaultRestrictionSettings(),
            is_array($data['restriction_settings'] ?? null) ? $data['restriction_settings'] : []
        );

        return DB::transaction(function () use ($family, $data, $minBudget, $maxBudget, $currency, $restrictionSettings, $userId): Event {
            $baseSlug = Str::slug((string) ($data['slug'] ?? $data['name']));
            $slug = $this->resolveUniqueSlug($family->id, $baseSlug);

            $event = Event::create([
                'family_id' => $family->id,
                'name' => $data['name'],
                'slug' => $slug,
                'event_type' => $data['event_type'] ?? 'christmas',
                'description' => $data['description'] ?? null,
                'cover_image_path' => $data['cover_image_path'] ?? null,
                'celebration_date' => $data['celebration_date'],
                'opens_at' => $data['opens_at'] ?? now(),
                'registration_deadline' => $data['registration_deadline'] ?? null,
                'timezone' => $data['timezone'] ?? $family->timezone ?? 'America/Lima',
                'min_budget' => $minBudget,
                'max_budget' => $maxBudget,
                'currency' => $currency,
                'max_participants' => (int) ($data['max_participants'] ?? 50),
                'status' => $data['status'] ?? self::STATUS_DRAFT,
                'restriction_settings' => $restrictionSettings,
                'reveal_settings' => $data['reveal_settings'] ?? [
                    'enable_countdown' => true,
                    'allow_secret_messages' => true,
                    'show_wishlist_on_reveal' => true,
                ],
                'is_locked' => false,
            ]);

            GiftBudget::create([
                'family_id' => $family->id,
                'event_id' => $event->id,
                'min_amount' => $minBudget,
                'max_amount' => $maxBudget,
                'recommended_amount' => (float) ($data['recommended_budget'] ?? round(($minBudget + $maxBudget) / 2, 2)),
                'currency' => $currency,
                'comments' => $data['budget_comments'] ?? null,
            ]);

            // Create the default active family rule restriction record (parent_child)
            $this->syncEventRestrictions($event, $restrictionSettings, [], [], $userId);

            $this->auditService->log(
                action: 'event.created',
                auditable: $event,
                newValues: $event->toArray(),
                familyId: $family->id,
                userId: $userId,
            );

            return $event->fresh(['giftBudget', 'restrictions']);
        });
    }

    /**
     * Update an existing event and its gift budget.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateEvent(Event $event, array $data, ?int $userId = null): Event
    {
        $minBudget = isset($data['min_budget']) ? (float) $data['min_budget'] : (float) $event->min_budget;
        $maxBudget = isset($data['max_budget']) ? (float) $data['max_budget'] : (float) $event->max_budget;

        if ($minBudget < 0 || $maxBudget < $minBudget) {
            throw new InvalidArgumentException('El presupuesto mínimo no puede ser negativo ni mayor que el presupuesto máximo.');
        }

        return DB::transaction(function () use ($event, $data, $minBudget, $maxBudget, $userId): Event {
            $oldValues = $event->toArray();
            $currency = isset($data['currency']) && is_string($data['currency']) && trim($data['currency']) !== ''
                ? strtoupper(trim($data['currency']))
                : $event->currency;

            $event->update([
                'name' => $data['name'] ?? $event->name,
                'event_type' => $data['event_type'] ?? $event->event_type,
                'description' => array_key_exists('description', $data) ? $data['description'] : $event->description,
                'cover_image_path' => array_key_exists('cover_image_path', $data) ? $data['cover_image_path'] : $event->cover_image_path,
                'celebration_date' => $data['celebration_date'] ?? $event->celebration_date,
                'opens_at' => array_key_exists('opens_at', $data) ? ($data['opens_at'] ?? $event->opens_at) : $event->opens_at,
                'registration_deadline' => array_key_exists('registration_deadline', $data) ? $data['registration_deadline'] : $event->registration_deadline,
                'timezone' => $data['timezone'] ?? $event->timezone,
                'min_budget' => $minBudget,
                'max_budget' => $maxBudget,
                'currency' => $currency,
                'max_participants' => isset($data['max_participants']) ? (int) $data['max_participants'] : $event->max_participants,
                'reveal_settings' => $data['reveal_settings'] ?? $event->reveal_settings,
            ]);

            GiftBudget::updateOrCreate(
                [
                    'family_id' => $event->family_id,
                    'event_id' => $event->id,
                ],
                [
                    'min_amount' => $minBudget,
                    'max_amount' => $maxBudget,
                    'recommended_amount' => (float) ($data['recommended_budget'] ?? round(($minBudget + $maxBudget) / 2, 2)),
                    'currency' => $event->currency,
                    'comments' => $data['budget_comments'] ?? $event->giftBudget?->comments,
                ]
            );

            $this->auditService->log(
                action: 'event.updated',
                auditable: $event,
                oldValues: $oldValues,
                newValues: $event->fresh()->toArray(),
                familyId: $event->family_id,
                userId: $userId,
            );

            return $event->fresh(['giftBudget', 'restrictions']);
        });
    }

    /**
     * Transition an event to a new status with validation.
     */
    public function changeStatus(Event $event, string $newStatus, ?int $userId = null): Event
    {
        if (! in_array($newStatus, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException("Estado de evento inválido: {$newStatus}");
        }

        $oldStatus = $event->status;
        $event->update(['status' => $newStatus]);

        $this->auditService->log(
            action: 'event.status_changed',
            auditable: $event,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $newStatus],
            familyId: $event->family_id,
            userId: $userId,
        );

        return $event->refresh();
    }

    /**
     * Synchronize family-level restriction toggles, custom prohibited pairs, and authorized exception pairs.
     * Prevents changing rules silently if an active draw already exists.
     *
     * @param  array<string, bool>  $restrictionSettings
     * @param  array<int, array{giver_member_id: int, receiver_member_id: int, is_bidirectional?: bool, reason?: ?string}>  $customPairs
     * @param  array<int, array{giver_member_id: int, receiver_member_id: int, is_bidirectional?: bool, reason?: ?string}>  $exceptionPairs
     */
    public function syncEventRestrictions(
        Event $event,
        array $restrictionSettings,
        array $customPairs = [],
        array $exceptionPairs = [],
        ?int $userId = null,
    ): void {
        if ($event->status === self::STATUS_DRAWN || $event->activeDraw()->exists()) {
            throw new DomainException(
                'No se pueden modificar las reglas o restricciones de un evento que ya tiene un sorteo activo. Anule primero el sorteo vigente.'
            );
        }

        $normalizedSettings = array_merge(
            $this->getDefaultRestrictionSettings(),
            array_map(fn ($v): bool => (bool) $v, $restrictionSettings)
        );

        $ruleTypeMap = [
            'forbid_parent_child' => 'parent_child',
            'forbid_siblings' => 'siblings',
            'forbid_spouses' => 'spouses',
            'forbid_grandparent_grandchild' => 'grandparent_grandchild',
            'forbid_uncle_nephew' => 'uncle_nephew',
            'forbid_in_laws' => 'in_laws',
            'forbid_cousins' => 'cousins',
            'forbid_repeat_previous_year' => 'repeat_previous_year',
        ];

        DB::transaction(function () use ($event, $normalizedSettings, $ruleTypeMap, $customPairs, $exceptionPairs, $userId): void {
            $event->update([
                'restriction_settings' => $normalizedSettings,
            ]);

            // Sync general family rules
            foreach ($ruleTypeMap as $settingKey => $ruleType) {
                $isActive = (bool) ($normalizedSettings[$settingKey] ?? false);

                EventRestriction::updateOrCreate(
                    [
                        'family_id' => $event->family_id,
                        'event_id' => $event->id,
                        'rule_type' => $ruleType,
                        'giver_member_id' => null,
                        'receiver_member_id' => null,
                        'is_exception' => false,
                    ],
                    [
                        'is_bidirectional' => true,
                        'is_active' => $isActive,
                        'reason' => $ruleType === 'parent_child'
                            ? 'Regla principal: padres e hijos no pueden regalarse entre sí.'
                            : "Regla familiar configurable: {$ruleType}",
                        'created_by' => $userId,
                    ]
                );
            }

            // Replace custom pairs and exception pairs if provided
            if ($customPairs !== [] || func_num_args() >= 3) {
                EventRestriction::query()
                    ->where('family_id', $event->family_id)
                    ->where('event_id', $event->id)
                    ->where('rule_type', 'custom_pair')
                    ->where('is_exception', false)
                    ->delete();

                foreach ($customPairs as $pair) {
                    $giverId = (int) $pair['giver_member_id'];
                    $receiverId = (int) $pair['receiver_member_id'];
                    if ($giverId === $receiverId) {
                        continue;
                    }

                    EventRestriction::create([
                        'family_id' => $event->family_id,
                        'event_id' => $event->id,
                        'rule_type' => 'custom_pair',
                        'giver_member_id' => $giverId,
                        'receiver_member_id' => $receiverId,
                        'is_bidirectional' => (bool) ($pair['is_bidirectional'] ?? true),
                        'is_active' => true,
                        'is_exception' => false,
                        'reason' => $pair['reason'] ?? 'Restricción individual configurada para el evento.',
                        'created_by' => $userId,
                    ]);
                }
            }

            if ($exceptionPairs !== [] || func_num_args() >= 4) {
                EventRestriction::query()
                    ->where('family_id', $event->family_id)
                    ->where('event_id', $event->id)
                    ->where('is_exception', true)
                    ->delete();

                foreach ($exceptionPairs as $pair) {
                    $giverId = (int) $pair['giver_member_id'];
                    $receiverId = (int) $pair['receiver_member_id'];
                    if ($giverId === $receiverId) {
                        continue;
                    }

                    EventRestriction::create([
                        'family_id' => $event->family_id,
                        'event_id' => $event->id,
                        'rule_type' => 'custom_exception',
                        'giver_member_id' => $giverId,
                        'receiver_member_id' => $receiverId,
                        'is_bidirectional' => (bool) ($pair['is_bidirectional'] ?? true),
                        'is_active' => true,
                        'is_exception' => true,
                        'reason' => $pair['reason'] ?? 'Excepción autorizada por el administrador.',
                        'created_by' => $userId,
                    ]);
                }
            }

            $this->auditService->log(
                action: 'event.restrictions_synced',
                auditable: $event,
                newValues: [
                    'restriction_settings' => $normalizedSettings,
                    'custom_pairs_count' => count($customPairs),
                    'exception_pairs_count' => count($exceptionPairs),
                ],
                familyId: $event->family_id,
                userId: $userId,
            );
        });
    }

    protected function resolveUniqueSlug(int $familyId, string $baseSlug): string
    {
        $slug = $baseSlug !== '' ? $baseSlug : 'evento-familiar';
        $counter = 1;

        while (Event::withTrashed()->where('family_id', $familyId)->where('slug', $slug)->exists()) {
            $counter++;
            $slug = "{$baseSlug}-{$counter}";
        }

        return $slug;
    }
}
