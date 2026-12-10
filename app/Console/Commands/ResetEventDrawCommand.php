<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\EventRestriction;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\AccessCodeService;
use App\Services\AuditService;
use App\Services\EventService;
use App\Services\GiftDrawService;
use App\Services\ParticipantService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('app:reset-draw {--slug=familia-valentin-sulca : Slug de la familia} {--event= : ID del evento (si se omite, toma el evento activo más reciente)} {--force : Ejecutar sin confirmación interactiva}')]
#[Description('Resetea el sorteo activo de un evento, reinicia revelaciones y asegura la participación de todos los integrantes activos de la familia.')]
class ResetEventDrawCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(
        GiftDrawService $giftDrawService,
        ParticipantService $participantService,
        AccessCodeService $accessCodeService,
        EventService $eventService,
        AuditService $auditService,
    ): int {
        $slug = (string) $this->option('slug');

        /** @var Family|null $family */
        $family = Family::query()->where('slug', $slug)->first();

        if ($family === null) {
            $this->error("No se encontró ninguna familia activa con el slug [{$slug}].");

            return self::FAILURE;
        }

        $eventOption = $this->option('event');

        /** @var Event|null $event */
        $event = $eventOption !== null && $eventOption !== ''
            ? Event::query()->where('family_id', $family->id)->find((int) $eventOption)
            : Event::query()
                ->where('family_id', $family->id)
                ->orderByDesc('celebration_date')
                ->orderByDesc('id')
                ->first();

        if ($event === null) {
            $this->error("No se encontró ningún evento activo para la familia [{$family->name}].");

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("¿Está seguro de resetear el sorteo del evento [{$event->name}] de [{$family->name}] conservando integrantes y deseos?")) {
            $this->warn('Operación cancelada.');

            return self::INVALID;
        }

        /** @var User|null $admin */
        $admin = $family->users()->orderBy('users.id')->first()
            ?? User::query()->where('is_super_admin', true)->orderBy('id')->first()
            ?? User::query()->orderBy('id')->first();

        if ($admin === null) {
            $this->error('No se encontró ningún usuario administrador para registrar la auditoría del reseteo.');

            return self::FAILURE;
        }

        $stats = DB::transaction(function () use (
            $family,
            $event,
            $admin,
            $giftDrawService,
            $participantService,
            $accessCodeService,
            $eventService,
            $auditService,
        ): array {
            $annulledVersion = null;
            $activeDraw = $event->activeDraw()->first();

            if ($activeDraw !== null) {
                $annulled = $giftDrawService->annulDraw(
                    $activeDraw,
                    $admin,
                    'Reseteo manual confirmado por el administrador.'
                );
                $annulledVersion = $annulled->version_number;
            }

            $event->update([
                'status' => EventService::STATUS_READY,
                'is_locked' => false,
            ]);

            $memberIds = FamilyMember::query()
                ->where('family_id', $family->id)
                ->where('status', 'active')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            $syncedParticipants = $memberIds !== []
                ? $participantService->syncParticipants($event->fresh(), $memberIds, ParticipantService::STATUS_CONFIRMED)
                : collect();

            $codesGenerated = 0;
            foreach ($syncedParticipants as $participant) {
                if (! $participant->activeAccessCode()->exists()) {
                    $accessCodeService->generateCodeForParticipant($participant, $admin);
                    $codesGenerated++;
                }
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
                $eventService->getDefaultRestrictionSettings(),
                is_array($event->restriction_settings) ? $event->restriction_settings : [],
                [
                    'forbid_parent_child' => true,
                    'forbid_spouses' => true,
                    'forbid_siblings' => true,
                ]
            );

            $event->update([
                'status' => EventService::STATUS_READY,
                'is_locked' => false,
                'restriction_settings' => $restrictionSettings,
            ]);

            foreach ([
                'parent_child' => 'Regla principal: padres e hijos no pueden regalarse entre sí.',
                'spouses' => 'Regla familiar configurable: spouses',
                'siblings' => 'Regla familiar configurable: siblings',
            ] as $ruleType => $reason) {
                EventRestriction::updateOrCreate(
                    [
                        'family_id' => $family->id,
                        'event_id' => $event->id,
                        'rule_type' => $ruleType,
                        'giver_member_id' => null,
                        'receiver_member_id' => null,
                        'is_exception' => false,
                    ],
                    [
                        'is_bidirectional' => true,
                        'is_active' => true,
                        'reason' => $reason,
                        'created_by' => $admin->id,
                    ]
                );
            }

            $auditService->log(
                action: 'draw.reset',
                auditable: $event,
                newValues: [
                    'status' => EventService::STATUS_READY,
                    'participants_count' => $syncedParticipants->count(),
                    'annulled_version' => $annulledVersion,
                ],
                familyId: $family->id,
                userId: $admin->id,
            );

            return [
                'event_name' => $event->name,
                'event_id' => $event->id,
                'annulled_version' => $annulledVersion,
                'participants_count' => $syncedParticipants->count(),
                'codes_generated' => $codesGenerated,
            ];
        });

        $this->info("Sorteo reseteado para [{$stats['event_name']}] (ID {$stats['event_id']}).");
        if ($stats['annulled_version'] !== null) {
            $this->line(" - Sorteo previo anulado: versión #{$stats['annulled_version']}");
        }
        $this->line(" - Participantes confirmados: {$stats['participants_count']}");
        $this->line(" - Códigos nuevos generados: {$stats['codes_generated']}");
        $this->line(' - Estado del evento: ready (listo para sortear)');

        return self::SUCCESS;
    }
}
