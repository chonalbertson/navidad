<?php

namespace Tests\Feature;

use App\Exceptions\ImpossibleDrawException;
use App\Models\Draw;
use App\Models\DrawAssignment;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\EventService;
use App\Services\GiftDrawFeasibilityService;
use App\Services\GiftDrawService;
use App\Services\ParticipantService;
use App\Services\RelationshipService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecretSantaDrawEngineTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Escenario 7: Restricciones padres-hijos en ambas direcciones.
     */
    public function test_parent_child_bidirectional_restriction_blocks_both_directions(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $family->users()->attach($admin->id, ['role' => 'owner']);

        $relationshipService = app(RelationshipService::class);
        $eventService = app(EventService::class);
        $participantService = app(ParticipantService::class);
        $feasibilityService = app(GiftDrawFeasibilityService::class);
        $drawService = app(GiftDrawService::class);

        $carlos = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Carlos']);
        $mateo = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Mateo']);
        $lucia = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Lucía']);
        $camila = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Camila']);

        // Carlos es padre de Mateo; Lucía es madre de Camila
        $relationshipService->createBidirectionalRelationship($family, $carlos, $mateo, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $lucia, $camila, RelationshipService::TYPE_PARENT);

        // Evento por defecto tiene forbid_parent_child = true y forbid_spouses = true
        $event = $eventService->createEvent($family, [
            'name' => 'Navidad Padres e Hijos',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        $participantService->syncParticipants($event, [$carlos->id, $mateo->id, $lucia->id, $camila->id]);

        $matrixBuild = $feasibilityService->buildCompatibilityMatrix($event);
        $matrix = $matrixBuild['matrix'];

        // Verificar bloqueo en AMBAS direcciones: Padre -> Hijo = false y Hijo -> Padre = false
        $this->assertFalse($matrix[$carlos->id][$mateo->id]);
        $this->assertFalse($matrix[$mateo->id][$carlos->id]);
        $this->assertFalse($matrix[$lucia->id][$camila->id]);
        $this->assertFalse($matrix[$camila->id][$lucia->id]);

        // Verificar que tíos y sobrinos o primos sí están permitidos por defecto
        $this->assertTrue($matrix[$carlos->id][$camila->id]);
        $this->assertTrue($matrix[$mateo->id][$lucia->id]);

        $draw = $drawService->executeDraw($event, $admin, 12345);

        foreach ($draw->assignments as $assignment) {
            $pair = [(int) $assignment->giver_member_id, (int) $assignment->receiver_member_id];
            $this->assertNotSame([$carlos->id, $mateo->id], $pair);
            $this->assertNotSame([$mateo->id, $carlos->id], $pair);
            $this->assertNotSame([$lucia->id, $camila->id], $pair);
            $this->assertNotSame([$camila->id, $lucia->id], $pair);
        }
    }

    /**
     * Escenario 8: Sorteo completo con 5, 10, 20 y 50 participantes.
     */
    public function test_complete_draw_with_5_10_20_and_50_participants(): void
    {
        $eventService = app(EventService::class);
        $participantService = app(ParticipantService::class);
        $relationshipService = app(RelationshipService::class);
        $drawService = app(GiftDrawService::class);

        foreach ([5, 10, 20, 50] as $size) {
            $family = Family::factory()->create(['name' => "Familia Escala {$size}"]);
            $admin = User::factory()->create(['current_family_id' => $family->id]);

            $members = FamilyMember::factory()->count($size)->create([
                'family_id' => $family->id,
            ]);

            // Crear algunos vínculos padre-hijo entre pares consecutivos para ejercitar restricciones reales
            for ($i = 0; $i + 1 < min($size, 10); $i += 2) {
                $relationshipService->createBidirectionalRelationship(
                    $family,
                    $members[$i],
                    $members[$i + 1],
                    RelationshipService::TYPE_PARENT
                );
            }

            $event = $eventService->createEvent($family, [
                'name' => "Sorteo {$size} Participantes",
                'celebration_date' => now()->addDays(15),
                'min_budget' => 50,
                'max_budget' => 150,
                'max_participants' => 100,
            ], $admin->id);

            $participantService->syncParticipants($event, $members->pluck('id')->all());

            $draw = $drawService->executeDraw($event, $admin, 1000 + $size);

            $this->assertSame('completed', $draw->status);
            $this->assertSame($size, $draw->participants_count);
            $this->assertCount($size, $draw->assignments);

            $givers = $draw->assignments->pluck('giver_member_id')->map(fn ($id) => (int) $id)->all();
            $receivers = $draw->assignments->pluck('receiver_member_id')->map(fn ($id) => (int) $id)->all();

            // Biyección perfecta de tamaño $size
            $this->assertCount($size, array_unique($givers));
            $this->assertCount($size, array_unique($receivers));
            $this->assertEmpty(array_diff($members->pluck('id')->all(), $givers));
            $this->assertEmpty(array_diff($members->pluck('id')->all(), $receivers));
        }
    }

    /**
     * Escenario 9: Ausencia de duplicados en quien regala y quien recibe.
     */
    public function test_draw_has_zero_duplicate_givers_or_receivers(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $members = FamilyMember::factory()->count(12)->create(['family_id' => $family->id]);

        $event = app(EventService::class)->createEvent($family, [
            'name' => 'Sorteo Sin Duplicados',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 50,
            'max_budget' => 100,
        ], $admin->id);

        app(ParticipantService::class)->syncParticipants($event, $members->pluck('id')->all());

        $draw = app(GiftDrawService::class)->executeDraw($event, $admin, 777);

        $giverIds = $draw->assignments->pluck('giver_member_id')->all();
        $receiverIds = $draw->assignments->pluck('receiver_member_id')->all();
        $giverParticipantIds = $draw->assignments->pluck('giver_participant_id')->all();
        $receiverParticipantIds = $draw->assignments->pluck('receiver_participant_id')->all();

        $this->assertSame(count($giverIds), count(array_unique($giverIds)));
        $this->assertSame(count($receiverIds), count(array_unique($receiverIds)));
        $this->assertSame(count($giverParticipantIds), count(array_unique($giverParticipantIds)));
        $this->assertSame(count($receiverParticipantIds), count(array_unique($receiverParticipantIds)));
    }

    /**
     * Escenario 10: Ausencia de autoasignaciones.
     */
    public function test_draw_never_assigns_participant_to_themselves(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $members = FamilyMember::factory()->count(8)->create(['family_id' => $family->id]);

        $event = app(EventService::class)->createEvent($family, [
            'name' => 'Sorteo Sin Autoasignación',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 40,
            'max_budget' => 120,
        ], $admin->id);

        app(ParticipantService::class)->syncParticipants($event, $members->pluck('id')->all());

        $drawService = app(GiftDrawService::class);

        // Ejecutar múltiples corridas con distintas semillas anulando entre cada una
        for ($run = 1; $run <= 5; $run++) {
            $draw = $drawService->executeDraw($event->fresh(), $admin, 500 + $run);

            foreach ($draw->assignments as $assignment) {
                $this->assertNotSame(
                    (int) $assignment->giver_member_id,
                    (int) $assignment->receiver_member_id,
                    'Ningún participante puede regalarse a sí mismo.'
                );
                $this->assertNotSame(
                    (int) $assignment->giver_participant_id,
                    (int) $assignment->receiver_participant_id
                );
            }

            $drawService->annulDraw($draw, $admin, "Prueba iteración {$run}");
        }
    }

    /**
     * Escenario 11: Imposibilidad de asignaciones prohibidas (padres-hijos, hermanos, parejas, pares personalizados y excepciones autorizadas).
     */
    public function test_draw_strictly_respects_all_active_restrictions_and_exceptions(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $relationshipService = app(RelationshipService::class);
        $eventService = app(EventService::class);
        $participantService = app(ParticipantService::class);
        $feasibilityService = app(GiftDrawFeasibilityService::class);
        $drawService = app(GiftDrawService::class);

        // 6 integrantes:
        // Pareja 1: Carlos y Elena (esposos)
        // Hijo de Carlos y Elena: Mateo
        // Hermana de Carlos: Lucía (casada con Marco)
        // Hermano menor: Jorge
        $carlos = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Carlos']);
        $elena = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Elena']);
        $mateo = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Mateo']);
        $lucia = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Lucía']);
        $marco = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Marco']);
        $jorge = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Jorge']);

        $relationshipService->createBidirectionalRelationship($family, $carlos, $elena, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($family, $carlos, $mateo, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $elena, $mateo, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $carlos, $lucia, RelationshipService::TYPE_SIBLING);
        $relationshipService->createBidirectionalRelationship($family, $carlos, $jorge, RelationshipService::TYPE_SIBLING);
        $relationshipService->createBidirectionalRelationship($family, $lucia, $jorge, RelationshipService::TYPE_SIBLING);
        $relationshipService->createBidirectionalRelationship($family, $lucia, $marco, RelationshipService::TYPE_SPOUSE);

        $event = $eventService->createEvent($family, [
            'name' => 'Sorteo Con Restricciones Familiares',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        $participantService->syncParticipants($event, [
            $carlos->id,
            $elena->id,
            $mateo->id,
            $lucia->id,
            $marco->id,
            $jorge->id,
        ]);

        // Activar forbid_parent_child, forbid_siblings, forbid_spouses,
        // agregar restricción personalizada (Marco -> Mateo prohibido),
        // y agregar excepción puntual autorizada entre hermanos (Lucía <-> Jorge permitido).
        $eventService->syncEventRestrictions(
            event: $event,
            restrictionSettings: [
                'forbid_parent_child' => true,
                'forbid_siblings' => true,
                'forbid_spouses' => true,
                'forbid_grandparent_grandchild' => false,
                'forbid_uncle_nephew' => false,
                'forbid_in_laws' => false,
                'forbid_cousins' => false,
            ],
            customPairs: [
                [
                    'giver_member_id' => $marco->id,
                    'receiver_member_id' => $mateo->id,
                    'is_bidirectional' => false,
                    'reason' => 'Marco ya le regaló a Mateo el año pasado.',
                ],
            ],
            exceptionPairs: [
                [
                    'giver_member_id' => $lucia->id,
                    'receiver_member_id' => $jorge->id,
                    'is_bidirectional' => true,
                    'reason' => 'Excepción autorizada entre Lucía y Jorge.',
                ],
            ],
            userId: $admin->id
        );

        $matrix = $feasibilityService->buildCompatibilityMatrix($event->fresh())['matrix'];

        // Verificar matriz:
        // Esposos bloqueados:
        $this->assertFalse($matrix[$carlos->id][$elena->id]);
        $this->assertFalse($matrix[$lucia->id][$marco->id]);
        // Padres-hijos bloqueados:
        $this->assertFalse($matrix[$carlos->id][$mateo->id]);
        $this->assertFalse($matrix[$mateo->id][$elena->id]);
        // Hermanos bloqueados (Carlos y Lucía):
        $this->assertFalse($matrix[$carlos->id][$lucia->id]);
        // Excepción autorizada entre hermanos (Lucía y Jorge) SÍ permitida:
        $this->assertTrue($matrix[$lucia->id][$jorge->id]);
        $this->assertTrue($matrix[$jorge->id][$lucia->id]);
        // Par personalizado unidireccional Marco -> Mateo bloqueado, pero Mateo -> Marco permitido:
        $this->assertFalse($matrix[$marco->id][$mateo->id]);
        $this->assertTrue($matrix[$mateo->id][$marco->id]);

        $draw = $drawService->executeDraw($event->fresh(), $admin, 2026);

        foreach ($draw->assignments as $assignment) {
            $g = (int) $assignment->giver_member_id;
            $r = (int) $assignment->receiver_member_id;
            $this->assertTrue($matrix[$g][$r], "La asignación {$g} -> {$r} debe estar permitida en la matriz.");
        }
    }

    /**
     * Escenario 12: Detección de sorteos imposibles sin guardar resultados parciales.
     */
    public function test_impossible_draw_detection_throws_exception_with_conflicts_and_saves_nothing(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $relationshipService = app(RelationshipService::class);
        $eventService = app(EventService::class);
        $participantService = app(ParticipantService::class);
        $drawService = app(GiftDrawService::class);

        // Caso imposible clásico: 1 Padre (Carlos) y 2 Hijos (Mateo y Valentina) = 3 participantes en total.
        // Con forbid_parent_child = true, Carlos no puede regalarle ni a Mateo ni a Valentina (0 destinatarios válidos).
        $carlos = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Carlos']);
        $mateo = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Mateo']);
        $valentina = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Valentina']);

        $relationshipService->createBidirectionalRelationship($family, $carlos, $mateo, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $carlos, $valentina, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $mateo, $valentina, RelationshipService::TYPE_SIBLING);

        $event = $eventService->createEvent($family, [
            'name' => 'Sorteo Imposible 3 Integrantes',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 50,
            'max_budget' => 100,
        ], $admin->id);

        $participantService->syncParticipants($event, [$carlos->id, $mateo->id, $valentina->id]);

        try {
            $drawService->executeDraw($event, $admin);
            $this->fail('Debió lanzar ImpossibleDrawException cuando el sorteo no tiene solución.');
        } catch (ImpossibleDrawException $exception) {
            $this->assertNotEmpty($exception->getConflicts());
            $this->assertNotEmpty($exception->getRecommendations());
            $this->assertFalse($exception->getFeasibilityReport()['feasible']);
        }

        // Verificar que NO se guardó ningún Draw ni ningún DrawAssignment parcial
        $this->assertSame(0, Draw::query()->where('event_id', $event->id)->count());
        $this->assertSame(0, DrawAssignment::query()->where('event_id', $event->id)->count());
        $this->assertNotSame(EventService::STATUS_DRAWN, $event->fresh()->status);
    }

    /**
     * Escenario 13: Reproducibilidad determinista con semilla controlada ($seed) vs aleatoriedad en producción.
     */
    public function test_seeded_draw_is_deterministic_and_reproducible(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $members = FamilyMember::factory()->count(10)->create(['family_id' => $family->id]);

        $event = app(EventService::class)->createEvent($family, [
            'name' => 'Sorteo Determinista',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        app(ParticipantService::class)->syncParticipants($event, $members->pluck('id')->all());

        $drawService = app(GiftDrawService::class);

        // Ejecución 1 con semilla 987654
        $draw1 = $drawService->executeDraw($event->fresh(), $admin, 987654);
        $map1 = $draw1->assignments()->pluck('receiver_member_id', 'giver_member_id')->all();
        $hash1 = $draw1->verification_hash;

        $drawService->annulDraw($draw1, $admin, 'Anulación para probar reproducibilidad con la misma semilla');

        // Ejecución 2 con la MISMA semilla 987654
        $draw2 = $drawService->executeDraw($event->fresh(), $admin, 987654);
        $map2 = $draw2->assignments()->pluck('receiver_member_id', 'giver_member_id')->all();
        $hash2 = $draw2->verification_hash;

        $this->assertSame($map1, $map2);
        $this->assertSame($hash1, $hash2);

        $drawService->annulDraw($draw2, $admin, 'Anulación para probar semilla distinta');

        // Ejecución 3 con una semilla DISTINTA
        $draw3 = $drawService->executeDraw($event->fresh(), $admin, 112233);
        $map3 = $draw3->assignments()->pluck('receiver_member_id', 'giver_member_id')->all();

        $this->assertNotSame($map1, $map3);
    }

    /**
     * Escenario 20: Concurrencia de sorteos y anulación controlada.
     */
    public function test_draw_concurrency_lock_and_controlled_administrative_annulment(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $members = FamilyMember::factory()->count(6)->create(['family_id' => $family->id]);

        $eventService = app(EventService::class);
        $participantService = app(ParticipantService::class);
        $drawService = app(GiftDrawService::class);

        $event = $eventService->createEvent($family, [
            'name' => 'Sorteo Concurrencia y Anulación',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        $participantService->syncParticipants($event, $members->pluck('id')->all());

        // 1. Ejecutar primer sorteo (versión 1)
        $drawV1 = $drawService->executeDraw($event, $admin, 42);
        $this->assertSame(1, $drawV1->version_number);
        $this->assertSame('completed', $drawV1->status);
        $this->assertSame(EventService::STATUS_DRAWN, $event->fresh()->status);

        // 2. Intentar ejecutar un segundo sorteo concurrente sin anular el vigente debe fallar
        try {
            $drawService->executeDraw($event->fresh(), $admin, 43);
            $this->fail('No debe permitir un segundo sorteo si ya existe un sorteo activo.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Ya existe un sorteo activo', $e->getMessage());
        }

        // 3. Intentar modificar restricciones o participantes con sorteo activo debe fallar
        try {
            $eventService->syncEventRestrictions($event->fresh(), ['forbid_siblings' => true]);
            $this->fail('No debe permitir cambiar reglas con sorteo activo.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('sorteo activo', $e->getMessage());
        }

        // 4. Anulación administrativa controlada requiere motivo obligatorio
        $annulledDraw = $drawService->annulDraw(
            $drawV1,
            $admin,
            'Se incorporará un primo adicional que llegó de viaje.'
        );

        $this->assertSame('annulled', $annulledDraw->status);
        $this->assertSame($admin->id, $annulledDraw->annulled_by);
        $this->assertNotNull($annulledDraw->annulled_at);
        $this->assertSame(EventService::STATUS_READY, $event->fresh()->status);

        // Verificar que la auditoría registró la anulación
        $this->assertDatabaseHas('draw_audit_logs', [
            'event_id' => $event->id,
            'draw_id' => $drawV1->id,
            'action' => 'draw_annulled',
        ]);

        // 5. Ahora sí se puede ejecutar un nuevo sorteo (versión 2)
        $drawV2 = $drawService->executeDraw($event->fresh(), $admin, 99);
        $this->assertSame(2, $drawV2->version_number);
        $this->assertSame('completed', $drawV2->status);
    }
}
