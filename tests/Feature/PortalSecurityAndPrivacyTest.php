<?php

namespace Tests\Feature;

use App\Models\DrawAssignment;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Policies\DrawPolicy;
use App\Policies\SecretMessagePolicy;
use App\Policies\WishlistPolicy;
use App\Services\AccessCodeService;
use App\Services\EventService;
use App\Services\GiftDrawService;
use App\Services\NotificationService;
use App\Services\ParticipantService;
use App\Services\SecretMessageService;
use App\Services\WhatsAppService;
use App\Services\WishlistService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Tests\TestCase;

class PortalSecurityAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Escenario 6: Códigos de acceso (generación, hash, autenticación, expiración, revocación y bloqueo por fuerza bruta).
     */
    public function test_secret_access_codes_lifecycle_and_brute_force_lockout(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $member = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Carlos']);

        $event = app(EventService::class)->createEvent($family, [
            'name' => 'Navidad Segura',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        $participant = app(ParticipantService::class)->addParticipant($event, $member);
        $accessCodeService = app(AccessCodeService::class);

        // 1. Generación de código formato FVS-XXXX-XXXX y hash SHA-256
        $generated = $accessCodeService->generateCodeForParticipant($participant, $admin);
        $plainCode = $generated['plain_code'];
        $codeModel = $generated['model'];

        $this->assertMatchesRegularExpression('/^FVS-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $plainCode);
        $this->assertSame(hash('sha256', $plainCode), $codeModel->code_hash);
        $this->assertSame($plainCode, $accessCodeService->getDecryptedCodeForAdmin($codeModel));

        // 2. Autenticación exitosa (incluso ingresando en minúsculas o sin guiones)
        $lowercaseWithoutDashes = strtolower(str_replace('-', '', $plainCode));
        $authenticatedParticipant = $accessCodeService->authenticateByCode($lowercaseWithoutDashes, '10.0.0.1');
        $this->assertSame($participant->id, $authenticatedParticipant->id);

        // 3. Regeneración revoca automáticamente el código anterior
        $regenerated = $accessCodeService->regenerateCode($participant, $admin);
        $newPlainCode = $regenerated['plain_code'];
        $this->assertSame(AccessCodeService::STATUS_REVOKED, $codeModel->fresh()->status);

        try {
            $accessCodeService->authenticateByCode($plainCode, '10.0.0.2');
            $this->fail('El código revocado no debe permitir autenticación.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('revocado', $e->getMessage());
        }

        // 4. Expiración de código
        $newCodeModel = $regenerated['model'];
        $newCodeModel->update(['expires_at' => now()->subMinute()]);

        try {
            $accessCodeService->authenticateByCode($newPlainCode, '10.0.0.3');
            $this->fail('El código expirado no debe permitir autenticación.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('expirado', $e->getMessage());
            $this->assertSame(AccessCodeService::STATUS_EXPIRED, $newCodeModel->fresh()->status);
        }

        // 5. Bloqueo por fuerza bruta tras 5 intentos fallidos sobre el prefijo del código activo
        $thirdGen = $accessCodeService->generateCodeForParticipant($participant, $admin);
        $thirdModel = $thirdGen['model'];
        $wrongCodeWithSamePrefix = $thirdModel->code_prefix.'-ZZZZ';

        for ($attempt = 1; $attempt <= AccessCodeService::MAX_FAILED_ATTEMPTS; $attempt++) {
            RateLimiter::clear('participant-access-code:10.0.0.50');
            try {
                $accessCodeService->authenticateByCode($wrongCodeWithSamePrefix, '10.0.0.50');
            } catch (DomainException) {
                // Intento fallido esperado
            }
        }

        $thirdModel->refresh();
        $this->assertSame(AccessCodeService::MAX_FAILED_ATTEMPTS, $thirdModel->failed_attempts);
        $this->assertNotNull($thirdModel->locked_until);
        $this->assertTrue($thirdModel->locked_until->isFuture());

        // Incluso ingresando el código correcto, mientras esté bloqueado debe rechazar el acceso
        RateLimiter::clear('participant-access-code:10.0.0.50');
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('temporalmente bloqueado');
        $accessCodeService->authenticateByCode($thirdGen['plain_code'], '10.0.0.50');
    }

    /**
     * Escenario 14: Protección de resultados y revelación individual.
     */
    public function test_participant_can_only_reveal_own_assignment_and_cannot_see_others(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id, 'is_super_admin' => true]);
        $family->users()->attach($admin->id, ['role' => 'owner']);

        $members = FamilyMember::factory()->count(4)->create(['family_id' => $family->id]);

        $event = app(EventService::class)->createEvent($family, [
            'name' => 'Sorteo Privacidad Estricta',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        $participants = app(ParticipantService::class)->syncParticipants($event, $members->pluck('id')->all());
        $draw = app(GiftDrawService::class)->executeDraw($event, $admin, 2026);

        $firstParticipant = $participants->first();
        $secondParticipant = $participants->get(1);

        // Revelación individual por parte del primer participante
        $revealedAssignment = app(GiftDrawService::class)->revealAssignmentForParticipant($firstParticipant, '192.168.1.10');

        $this->assertSame($firstParticipant->id, (int) $revealedAssignment->giver_participant_id);
        $this->assertTrue($revealedAssignment->is_revealed);
        $this->assertTrue($firstParticipant->fresh()->has_revealed);
        $this->assertSame(1, $firstParticipant->fresh()->reveal_count);

        // El segundo participante aún aparece como NO revelado
        $this->assertFalse($secondParticipant->fresh()->has_revealed);

        // DrawPolicy garantiza que ni siquiera el Super Admin ni otro participante pueden ver asignaciones ajenas
        $drawPolicy = new DrawPolicy;
        $this->assertTrue($drawPolicy->viewAssignment(null, $revealedAssignment, $firstParticipant->id));
        $this->assertFalse($drawPolicy->viewAssignment($admin, $revealedAssignment, $secondParticipant->id));
        $this->assertFalse($drawPolicy->viewAssignment($admin, $revealedAssignment, null));
    }

    /**
     * Escenario 15: Listas de deseos y privacidad estricta (solo el dueño y quien le regala pueden verla).
     */
    public function test_wishlist_privacy_allows_only_owner_and_assigned_giver(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $members = FamilyMember::factory()->count(5)->create(['family_id' => $family->id]);

        $event = app(EventService::class)->createEvent($family, [
            'name' => 'Navidad Deseos Privados',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        $participants = app(ParticipantService::class)->syncParticipants($event, $members->pluck('id')->all());
        $wishlistService = app(WishlistService::class);

        foreach ($participants as $participant) {
            $wishlistService->addItem($participant, [
                'name' => "Regalo deseado por {$participant->member->first_name}",
                'priority' => WishlistService::PRIORITY_HIGH,
                'estimated_price' => 99.90,
            ]);
        }

        $draw = app(GiftDrawService::class)->executeDraw($event, $admin, 555);

        /** @var DrawAssignment $sampleAssignment */
        $sampleAssignment = $draw->assignments->first();
        $giverMemberId = (int) $sampleAssignment->giver_member_id;
        $receiverMemberId = (int) $sampleAssignment->receiver_member_id;

        // Buscar un tercer integrante que NO sea ni el dueño (receiver) ni quien le regala (giver)
        $unrelatedMemberId = $members->pluck('id')
            ->first(fn (int $id) => $id !== $giverMemberId && $id !== $receiverMemberId);

        // 1. El propio dueño puede ver y editar su lista de deseos
        $this->assertTrue($wishlistService->canMemberViewWishlist($event, $receiverMemberId, $receiverMemberId));
        $ownerView = $wishlistService->getWishlistForViewer($event, $receiverMemberId, $receiverMemberId);
        $this->assertNotNull($ownerView);
        $this->assertCount(1, $ownerView->items);

        // 2. El Amigo Secreto asignado (giver) PUEDE ver la lista de deseos de su destinatario (receiver)
        $this->assertTrue($wishlistService->canMemberViewWishlist($event, $giverMemberId, $receiverMemberId));
        $giverView = $wishlistService->getWishlistForViewer($event, $giverMemberId, $receiverMemberId);
        $this->assertNotNull($giverView);

        // 3. El destinatario NO puede ver la lista de quien le regala (a menos que sea un ciclo de 2, aquí son 5)
        if (! $draw->assignments->contains(fn ($a) => (int) $a->giver_member_id === $receiverMemberId && (int) $a->receiver_member_id === $giverMemberId)) {
            $this->assertFalse($wishlistService->canMemberViewWishlist($event, $receiverMemberId, $giverMemberId));
        }

        // 4. Un tercer integrante no relacionado NO puede ver la lista de deseos
        $this->assertFalse($wishlistService->canMemberViewWishlist($event, $unrelatedMemberId, $receiverMemberId));

        $wishlistPolicy = new WishlistPolicy($wishlistService);
        $this->assertTrue($wishlistPolicy->view(null, $ownerView, $receiverMemberId));
        $this->assertTrue($wishlistPolicy->view(null, $ownerView, $giverMemberId));
        $this->assertFalse($wishlistPolicy->view(null, $ownerView, $unrelatedMemberId));
        $this->assertTrue($wishlistPolicy->update(null, $ownerView, $receiverMemberId));
        $this->assertFalse($wishlistPolicy->update(null, $ownerView, $giverMemberId));

        $this->expectException(AuthorizationException::class);
        $wishlistService->getWishlistForViewer($event, $unrelatedMemberId, $receiverMemberId);
    }

    /**
     * Escenario 16: Mensajes secretos anónimos en ambas direcciones sin revelar identidad.
     */
    public function test_secret_messages_hide_sender_identity_and_block_unrelated_members(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $members = FamilyMember::factory()->count(4)->create(['family_id' => $family->id]);

        $event = app(EventService::class)->createEvent($family, [
            'name' => 'Mensajes Secretos',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        app(ParticipantService::class)->syncParticipants($event, $members->pluck('id')->all());
        $draw = app(GiftDrawService::class)->executeDraw($event, $admin, 888);

        /** @var DrawAssignment $assignment */
        $assignment = $draw->assignments->first();
        $giverId = (int) $assignment->giver_member_id;
        $receiverId = (int) $assignment->receiver_member_id;
        $outsiderId = (int) $members->pluck('id')->first(fn (int $id) => $id !== $giverId && $id !== $receiverId);

        $messageService = app(SecretMessageService::class);

        // 1. El dador (Amigo Secreto) envía un mensaje a su destinatario
        $msgFromSanta = $messageService->sendMessage(
            event: $event,
            senderMemberId: $giverId,
            direction: SecretMessageService::DIRECTION_GIVER_TO_RECEIVER,
            messageText: '<b>¡Hola!</b> ¿Prefieres color azul o verde?'
        );

        // Verificar sanitización de etiquetas HTML y alias anónimo
        $this->assertSame('¡Hola! ¿Prefieres color azul o verde?', $msgFromSanta->message);
        $this->assertSame('Tu Amigo Secreto', $msgFromSanta->sender_alias);

        // 2. El destinatario responde a su Amigo Secreto sin conocer su identidad
        $replyToSanta = $messageService->sendMessage(
            event: $event,
            senderMemberId: $receiverId,
            direction: SecretMessageService::DIRECTION_RECEIVER_TO_GIVER,
            messageText: '¡Prefiero color verde bosque, muchas gracias!'
        );

        $this->assertSame($giverId, (int) $replyToSanta->recipient_member_id);
        $this->assertSame('Tu Amigo Asignado', $replyToSanta->sender_alias);

        // 3. Cuando el destinatario consulta su conversación con su Amigo Secreto,
        // el campo sender_member_id del mensaje recibido viene en NULL para NO filtrar quién es su Amigo Secreto
        $receiverConvo = $messageService->getConversationForParticipant($event, $receiverId);
        $this->assertNotEmpty($receiverConvo['with_my_secret_santa']);

        $incomingMessageForReceiver = collect($receiverConvo['with_my_secret_santa'])
            ->firstWhere('id', $msgFromSanta->id);

        $this->assertNotNull($incomingMessageForReceiver);
        $this->assertNull($incomingMessageForReceiver['sender_member_id']);
        $this->assertSame('Tu Amigo Secreto', $incomingMessageForReceiver['sender_alias']);

        // 4. Un tercer integrante no involucrado no puede ver estos mensajes
        $policy = new SecretMessagePolicy;
        $this->assertTrue($policy->view(null, $msgFromSanta, $giverId));
        $this->assertTrue($policy->view(null, $msgFromSanta, $receiverId));
        $this->assertFalse($policy->view(null, $msgFromSanta, $outsiderId));
    }

    /**
     * Escenario 17: Control de presupuestos en Soles Peruanos (PEN) y validación min <= max.
     */
    public function test_gift_budget_validation_in_pen(): void
    {
        $family = Family::factory()->create(['currency' => 'PEN']);
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $eventService = app(EventService::class);

        $event = $eventService->createEvent($family, [
            'name' => 'Intercambio Soles Peruanos',
            'celebration_date' => now()->addDays(25),
            'min_budget' => 60.00,
            'max_budget' => 140.00,
            'recommended_budget' => 100.00,
            'currency' => 'PEN',
            'budget_comments' => 'Regalos entre S/ 60 y S/ 140.',
        ], $admin->id);

        $this->assertSame('PEN', $event->currency);
        $this->assertEquals(60.00, (float) $event->min_budget);
        $this->assertEquals(140.00, (float) $event->max_budget);
        $this->assertNotNull($event->giftBudget);
        $this->assertEquals(100.00, (float) $event->giftBudget->recommended_amount);
        $this->assertSame('PEN', $event->giftBudget->currency);

        // Validar que min_budget > max_budget lanza excepción
        $this->expectException(InvalidArgumentException::class);
        $eventService->createEvent($family, [
            'name' => 'Evento Presupuesto Inválido',
            'celebration_date' => now()->addDays(25),
            'min_budget' => 200.00,
            'max_budget' => 80.00,
            'currency' => 'PEN',
        ], $admin->id);
    }

    /**
     * Escenario 18: Notificaciones y WhatsApp (respeto de privacidad sin enviar nombre del destinatario y estado honesto sin credenciales).
     */
    public function test_whatsapp_and_notifications_never_leak_recipient_name(): void
    {
        config([
            'services.whatsapp.enabled' => false,
            'services.whatsapp.phone_number_id' => null,
            'services.whatsapp.access_token' => null,
        ]);

        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);

        $carlos = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'first_name' => 'Carlos',
            'last_name' => 'Valentín',
            'phone' => '987654321',
        ]);
        $elena = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'first_name' => 'Elena',
            'last_name' => 'Morales',
            'phone' => '912345678',
        ]);
        $lucia = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'first_name' => 'Lucía',
            'last_name' => 'Quispe',
            'phone' => '955667788',
        ]);

        $event = app(EventService::class)->createEvent($family, [
            'name' => 'Navidad WhatsApp Seguro',
            'celebration_date' => now()->addDays(20),
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        $participants = app(ParticipantService::class)->syncParticipants($event, [
            $carlos->id,
            $elena->id,
            $lucia->id,
        ]);

        $draw = app(GiftDrawService::class)->executeDraw($event, $admin, 101);
        $carlosParticipant = $participants->firstWhere('family_member_id', $carlos->id);

        /** @var DrawAssignment $carlosAssignment */
        $carlosAssignment = $draw->assignments->firstWhere('giver_member_id', $carlos->id);
        $assignedRecipient = FamilyMember::findOrFail($carlosAssignment->receiver_member_id);

        $notificationService = app(NotificationService::class);
        $whatsAppService = app(WhatsAppService::class);

        // 1. Sin credenciales configuradas, isConfigured() es false y el estado es 'disabled' (jamás finge 'sent')
        $this->assertFalse($whatsAppService->isConfigured());

        $drawNotification = $notificationService->sendDrawReadyNotification($carlosParticipant);
        $this->assertSame(WhatsAppService::STATUS_DISABLED, $drawNotification->status);
        $this->assertSame('51987654321', $drawNotification->recipient_phone);

        // 2. Verificar que el cuerpo del mensaje NUNCA contiene el nombre del destinatario asignado en el sorteo
        $messageBody = (string) ($drawNotification->payload['text']['body'] ?? '');
        $this->assertStringContainsString('Carlos', $messageBody);
        $this->assertStringNotContainsString($assignedRecipient->first_name, $messageBody);
        $this->assertStringNotContainsString($assignedRecipient->full_name, $messageBody);

        // 3. Verificar envío exitoso cuando Cloud API está habilitada con Http::fake()
        config([
            'services.whatsapp.enabled' => true,
            'services.whatsapp.phone_number_id' => '1234567890',
            'services.whatsapp.access_token' => 'test-secret-token',
        ]);

        Http::fake([
            '*' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.TEST12345']],
            ], 200),
        ]);

        $codeNotification = $notificationService->sendAccessCodeNotification($carlosParticipant, 'FVS-ABCD-2345');
        $this->assertSame(WhatsAppService::STATUS_SENT, $codeNotification->status);
        $this->assertSame('wamid.TEST12345', $codeNotification->external_message_id);

        $codeBody = (string) ($codeNotification->payload['text']['body'] ?? '');
        $this->assertStringContainsString('FVS-ABCD-2345', $codeBody);
        $this->assertStringNotContainsString($assignedRecipient->first_name, $codeBody);
    }

    /**
     * Escenario adicional: Recuperación de contraseña de administrador y gestión de usuarios/roles/reportes familiares.
     */
    public function test_admin_password_recovery_and_family_users_roles_management(): void
    {
        $family = Family::factory()->create(['name' => 'Familia Valentín Sulca']);
        $admin = User::factory()->create([
            'email' => 'recuperar@valentin-sulca.pe',
            'current_family_id' => $family->id,
        ]);
        $family->users()->attach($admin->id, ['role' => 'owner']);

        // 1. Solicitar recuperación de contraseña
        $this->get('/forgot-password')->assertOk();
        $this->post('/forgot-password', ['email' => 'recuperar@valentin-sulca.pe'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status');

        // 2. Restablecer contraseña con token válido
        $token = Password::broker()->createToken($admin);
        $this->get("/reset-password/{$token}?email=recuperar@valentin-sulca.pe")->assertOk();

        $this->post('/reset-password', [
            'token' => $token,
            'email' => 'recuperar@valentin-sulca.pe',
            'password' => 'NuevaClave2026!',
            'password_confirmation' => 'NuevaClave2026!',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('NuevaClave2026!', $admin->fresh()->password));

        // 3. Acceso a pestañas de Reportes, Usuarios y Roles en SettingsController
        $this->actingAs($admin)->get('/admin/settings?tab=reports')->assertOk();
        $this->actingAs($admin)->get('/admin/settings?tab=users')->assertOk();
        $this->actingAs($admin)->get('/admin/settings?tab=roles')->assertOk();

        // 4. Crear/vincular un nuevo usuario administrador a la familia y actualizar su rol
        $this->actingAs($admin)->post('/admin/settings', [
            'section' => 'create_admin_user',
            'name' => 'Jorge Valentín Sulca',
            'email' => 'jorge@valentin-sulca.pe',
            'phone' => '+51999888777',
            'role' => 'moderator',
            'password' => 'JorgeNavidad2026!',
        ])->assertRedirect('/admin/settings?tab=users');

        $jorge = User::where('email', 'jorge@valentin-sulca.pe')->firstOrFail();
        $this->assertSame('moderator', $family->users()->where('users.id', $jorge->id)->first()->pivot->role);

        $this->actingAs($admin)->post('/admin/settings', [
            'section' => 'update_user_role',
            'target_user_id' => $jorge->id,
            'role' => 'admin',
        ])->assertRedirect('/admin/settings?tab=roles');

        $this->assertSame('admin', $family->users()->where('users.id', $jorge->id)->first()->pivot->role);
    }
}
