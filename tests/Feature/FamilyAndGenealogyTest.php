<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureFamilyTenantAccess;
use App\Models\Event;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\FamilyTreeService;
use App\Services\RelationshipResolverService;
use App\Services\RelationshipService;
use Database\Seeders\FamilyValentinSulcaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class FamilyAndGenealogyTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Escenario 1: Registro de familias.
     */
    public function test_family_registration(): void
    {
        $owner = User::factory()->create([
            'name' => 'Don Héctor Valentín',
            'email' => 'hector@valentinsulca.pe',
        ]);

        $family = Family::create([
            'name' => 'Familia Valentín Sulca',
            'slug' => 'familia-valentin-sulca',
            'description' => 'Familia principal para eventos navideños.',
            'settings' => [
                'theme' => 'festive-red-gold',
                'allow_minor_participation' => true,
            ],
            'timezone' => 'America/Lima',
            'currency' => 'PEN',
            'status' => 'active',
        ]);

        $family->users()->attach($owner->id, [
            'role' => 'owner',
            'permissions' => json_encode(['*']),
        ]);

        $owner->update(['current_family_id' => $family->id]);

        $this->assertDatabaseHas('families', [
            'id' => $family->id,
            'name' => 'Familia Valentín Sulca',
            'slug' => 'familia-valentin-sulca',
            'timezone' => 'America/Lima',
            'currency' => 'PEN',
            'status' => 'active',
        ]);

        $this->assertTrue($owner->fresh()->canAccessFamily($family));
        $this->assertSame($family->id, $owner->fresh()->currentFamily?->id);
    }

    /**
     * Escenario 2: Separación de familias / Aislamiento multi-tenant.
     */
    public function test_multi_tenant_family_isolation_prevents_cross_family_access(): void
    {
        $familyA = Family::factory()->create(['name' => 'Familia Valentín Sulca', 'slug' => 'familia-a']);
        $familyB = Family::factory()->create(['name' => 'Familia Quispe Rojas', 'slug' => 'familia-b']);

        $adminA = User::factory()->create(['current_family_id' => $familyA->id, 'is_super_admin' => false]);
        $adminB = User::factory()->create(['current_family_id' => $familyB->id, 'is_super_admin' => false]);

        $familyA->users()->attach($adminA->id, ['role' => 'owner']);
        $familyB->users()->attach($adminB->id, ['role' => 'owner']);

        $memberA = FamilyMember::factory()->create(['family_id' => $familyA->id, 'first_name' => 'Carlos']);
        $memberB = FamilyMember::factory()->create(['family_id' => $familyB->id, 'first_name' => 'Pedro']);

        $eventB = Event::factory()->create(['family_id' => $familyB->id, 'name' => 'Navidad Familia B']);

        // 1. Verificar alcance por familia (scopeForFamily)
        $scopedMembersForA = FamilyMember::query()->forFamily($familyA)->pluck('id')->all();
        $this->assertContains($memberA->id, $scopedMembersForA);
        $this->assertNotContains($memberB->id, $scopedMembersForA);

        // 2. Verificar políticas de acceso cruzado
        $this->assertTrue(Gate::forUser($adminA)->allows('view', $familyA));
        $this->assertFalse(Gate::forUser($adminA)->allows('view', $familyB));
        $this->assertFalse(Gate::forUser($adminA)->allows('update', $memberB));
        $this->assertFalse(Gate::forUser($adminA)->allows('view', $eventB));

        // 3. Verificar que RelationshipService rechaza vincular integrantes de distintas familias
        $relationshipService = app(RelationshipService::class);
        $this->expectException(InvalidArgumentException::class);
        $relationshipService->createBidirectionalRelationship(
            $familyA,
            $memberA,
            $memberB,
            RelationshipService::TYPE_SIBLING
        );
    }

    /**
     * Escenario 2 (continuación): Middleware EnsureFamilyTenantAccess bloquea recursos de otra familia.
     */
    public function test_tenant_middleware_blocks_route_models_from_another_family(): void
    {
        $familyA = Family::factory()->create();
        $familyB = Family::factory()->create();

        $userA = User::factory()->create(['current_family_id' => $familyA->id, 'is_super_admin' => false]);
        $familyA->users()->attach($userA->id, ['role' => 'admin']);

        $eventFromB = Event::factory()->create(['family_id' => $familyB->id]);

        $request = Request::create('/admin/events/'.$eventFromB->id, 'GET');
        $request->setUserResolver(fn () => $userA);

        $route = new Route('GET', '/admin/events/{event}', fn () => response('ok'));
        $route->bind($request);
        $route->setParameter('event', $eventFromB);
        $request->setRouteResolver(fn () => $route);

        $middleware = new EnsureFamilyTenantAccess;

        $this->expectException(HttpException::class);
        $middleware->handle($request, fn () => response('ok'));
    }

    /**
     * Escenario 3: Creación de integrantes (incluyendo menores de edad sin correo ni teléfono y con tutor).
     */
    public function test_creating_family_members_including_minors_without_email(): void
    {
        $family = Family::factory()->create(['name' => 'Familia Valentín Sulca']);
        $treeService = app(FamilyTreeService::class);

        $father = $treeService->addMemberWithRelationship($family, [
            'first_name' => 'Carlos',
            'last_name' => 'Valentín Sulca',
            'nickname' => 'Tío Carlos',
            'gender' => 'male',
            'email' => 'carlos@valentinsulca.pe',
            'phone' => '+51987654321',
            'is_minor' => false,
            'generation_level' => 0,
        ]);

        $minorChild = $treeService->addMemberWithRelationship(
            family: $family,
            memberData: [
                'first_name' => 'Santiago',
                'last_name' => 'Valentín Morales',
                'nickname' => 'Santi',
                'gender' => 'male',
                'email' => null,
                'phone' => null,
                'is_minor' => true,
                'guardian_member_id' => $father->id,
                'generation_level' => 1,
            ],
            relatedMemberId: $father->id,
            relationshipType: RelationshipService::TYPE_CHILD,
        );

        $this->assertTrue($minorChild->is_minor);
        $this->assertNull($minorChild->email);
        $this->assertNull($minorChild->phone);
        $this->assertSame($father->id, $minorChild->guardian_member_id);
        $this->assertSame($father->id, $minorChild->guardian?->id);
        $this->assertTrue($father->wards()->whereKey($minorChild->id)->exists());

        // Verificar que la relación bidireccional se creó automáticamente
        $this->assertDatabaseHas('family_relationships', [
            'family_id' => $family->id,
            'member_id' => $father->id,
            'related_member_id' => $minorChild->id,
            'relationship_type' => RelationshipService::TYPE_PARENT,
        ]);
        $this->assertDatabaseHas('family_relationships', [
            'family_id' => $family->id,
            'member_id' => $minorChild->id,
            'related_member_id' => $father->id,
            'relationship_type' => RelationshipService::TYPE_CHILD,
        ]);
    }

    /**
     * Escenario 4: Relaciones familiares bidireccionales y validación de consistencia.
     */
    public function test_bidirectional_family_relationships_and_consistency_validation(): void
    {
        $family = Family::factory()->create();
        $relationshipService = app(RelationshipService::class);

        $grandfather = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Héctor']);
        $father = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Carlos']);
        $son = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Mateo']);

        // 1. Registrar Padre -> Hijo crea ambos sentidos (parent y child)
        $result = $relationshipService->createBidirectionalRelationship(
            $family,
            $grandfather,
            $father,
            RelationshipService::TYPE_PARENT
        );

        $this->assertSame(RelationshipService::TYPE_PARENT, $result['forward']->relationship_type);
        $this->assertSame(RelationshipService::TYPE_CHILD, $result['reverse']->relationship_type);

        $relationshipService->createBidirectionalRelationship(
            $family,
            $father,
            $son,
            RelationshipService::TYPE_PARENT
        );

        // 2. No se permite relación de un integrante consigo mismo
        try {
            $relationshipService->createBidirectionalRelationship(
                $family,
                $father,
                $father,
                RelationshipService::TYPE_SIBLING
            );
            $this->fail('Debió lanzar excepción por auto-parentesco.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('consigo mismo', $e->getMessage());
        }

        // 3. No se permite registrar que el padre es simultáneamente hermano o hijo de su propio hijo
        try {
            $relationshipService->createBidirectionalRelationship(
                $family,
                $father,
                $son,
                RelationshipService::TYPE_SIBLING
            );
            $this->fail('Debió lanzar excepción por parentesco incompatible.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Inconsistencia de parentesco', $e->getMessage());
        }

        // 4. No se permite ciclo genealógico (el nieto no puede ser padre de su abuelo)
        try {
            $relationshipService->createBidirectionalRelationship(
                $family,
                $son,
                $grandfather,
                RelationshipService::TYPE_PARENT
            );
            $this->fail('Debió lanzar excepción por ciclo jerárquico.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Inconsistencia jerárquica', $e->getMessage());
        }
    }

    /**
     * Escenario 5: Árbol genealógico e inferencia de parentescos derivados.
     */
    public function test_family_tree_graph_and_derived_relationship_inference(): void
    {
        $family = Family::factory()->create(['name' => 'Familia Valentín Sulca']);
        $relationshipService = app(RelationshipService::class);
        $resolver = app(RelationshipResolverService::class);
        $treeService = app(FamilyTreeService::class);

        $abuelo = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Héctor', 'gender' => 'male']);
        $abuela = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Rosa', 'gender' => 'female']);
        $carlos = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Carlos', 'gender' => 'male']);
        $lucia = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Lucía', 'gender' => 'female']);
        $marco = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Marco', 'gender' => 'male']);
        $mateo = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Mateo', 'gender' => 'male']);
        $camila = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Camila', 'gender' => 'female']);

        // Vínculos directos: Abuelos -> Carlos y Lucía; Carlos -> Mateo; Lucía (casada con Marco) -> Camila
        $relationshipService->createBidirectionalRelationship($family, $abuelo, $abuela, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($family, $abuelo, $carlos, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $abuela, $carlos, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $abuelo, $lucia, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $abuela, $lucia, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $lucia, $marco, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($family, $carlos, $mateo, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $lucia, $camila, RelationshipService::TYPE_PARENT);

        $resolution = $resolver->resolveFamilyRelationships($family, true);

        $this->assertNotEmpty($resolution['direct']);
        $this->assertNotEmpty($resolution['inferred']);
        $this->assertNotEmpty($resolution['ambiguous']);

        // Verificar inferencias automáticas:
        // 1. Carlos y Lucía son hermanos (comparten progenitores)
        $this->assertTrue($resolver->areRelatedAs($family->id, $carlos->id, $lucia->id, [RelationshipService::TYPE_SIBLING]));

        // 2. Héctor es abuelo de Mateo y Camila
        $this->assertTrue($resolver->areRelatedAs($family->id, $abuelo->id, $mateo->id, [RelationshipService::TYPE_GRANDPARENT]));
        $this->assertTrue($resolver->areRelatedAs($family->id, $mateo->id, $abuelo->id, [RelationshipService::TYPE_GRANDCHILD]));

        // 3. Lucía es tía de Mateo y Carlos es tío de Camila
        $this->assertTrue($resolver->areRelatedAs($family->id, $lucia->id, $mateo->id, [RelationshipService::TYPE_UNCLE_AUNT]));
        $this->assertTrue($resolver->areRelatedAs($family->id, $carlos->id, $camila->id, [RelationshipService::TYPE_UNCLE_AUNT]));

        // 4. Mateo y Camila son primos
        $this->assertTrue($resolver->areRelatedAs($family->id, $mateo->id, $camila->id, [RelationshipService::TYPE_COUSIN]));

        // 5. Marco (esposo de Lucía) aparece como sugerencia ambigua (requiere confirmación) respecto a Camila (progenitor no enlazado) y Mateo (tío político)
        $ambiguousTypes = collect($resolution['ambiguous']);
        $this->assertTrue($ambiguousTypes->contains(fn (array $item) => $item['member_id'] === $marco->id && $item['requires_confirmation'] === true));

        // 6. Auto-layout y estructura del grafo en 3 generaciones (-1, 0, +1)
        $treeService->autoLayoutTree($family);
        $graph = $treeService->getTreeGraph($family);

        $this->assertSame(7, $graph['stats']['total_members']);
        $this->assertSame(3, $graph['stats']['total_generations']);
        $this->assertArrayHasKey(-1, $graph['generations']);
        $this->assertArrayHasKey(0, $graph['generations']);
        $this->assertArrayHasKey(1, $graph['generations']);
    }

    /**
     * Escenario 19: Acceso multiusuario y permisos por familia.
     */
    public function test_multi_user_family_authorization_policies(): void
    {
        $family = Family::factory()->create();
        $otherFamily = Family::factory()->create();

        $superAdmin = User::factory()->create(['is_super_admin' => true]);
        $owner = User::factory()->create(['is_super_admin' => false, 'current_family_id' => $family->id]);
        $organizer = User::factory()->create(['is_super_admin' => false, 'current_family_id' => $family->id]);
        $viewer = User::factory()->create(['is_super_admin' => false, 'current_family_id' => $family->id]);
        $outsider = User::factory()->create(['is_super_admin' => false, 'current_family_id' => $otherFamily->id]);

        $family->users()->attach($owner->id, ['role' => 'owner']);
        $family->users()->attach($organizer->id, ['role' => 'event_organizer']);
        $family->users()->attach($viewer->id, ['role' => 'viewer']);
        $otherFamily->users()->attach($outsider->id, ['role' => 'owner']);

        $event = Event::factory()->create(['family_id' => $family->id, 'is_locked' => false]);

        // Super Admin tiene acceso global
        $this->assertTrue(Gate::forUser($superAdmin)->allows('view', $family));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('delete', $family));
        $this->assertTrue(Gate::forUser($superAdmin)->allows('view', $otherFamily));

        // Owner puede actualizar y eliminar su familia
        $this->assertTrue(Gate::forUser($owner)->allows('update', $family));
        $this->assertTrue(Gate::forUser($owner)->allows('delete', $family));
        $this->assertTrue(Gate::forUser($owner)->allows('executeDraw', $event));

        // Event Organizer puede actualizar la familia y gestionar eventos, pero NO eliminar la familia
        $this->assertTrue(Gate::forUser($organizer)->allows('update', $family));
        $this->assertFalse(Gate::forUser($organizer)->allows('delete', $family));
        $this->assertTrue(Gate::forUser($organizer)->allows('executeDraw', $event));

        // Viewer puede ver la familia, pero no actualizar ni eliminar la familia
        $this->assertTrue(Gate::forUser($viewer)->allows('view', $family));
        $this->assertFalse(Gate::forUser($viewer)->allows('update', $family));
        $this->assertFalse(Gate::forUser($viewer)->allows('delete', $family));

        // Outsider de otra familia no puede ver ni operar en esta familia
        $this->assertFalse(Gate::forUser($outsider)->allows('view', $family));
        $this->assertFalse(Gate::forUser($outsider)->allows('update', $family));
        $this->assertFalse(Gate::forUser($outsider)->allows('executeDraw', $event));
    }

    /**
     * Verifica que el Seeder de demostración "Familia Valentín Sulca" y el comando de limpieza funcionan correctamente.
     */
    public function test_demo_seeder_and_purge_command_work_cleanly(): void
    {
        $this->seed(FamilyValentinSulcaSeeder::class);

        $family = Family::query()->where('slug', 'familia-valentin-sulca')->first();
        $this->assertNotNull($family);
        $this->assertSame(31, $family->members()->count());
        $this->assertSame(1, $family->events()->count());

        $event = $family->events()->first();
        $this->assertNotNull($event?->activeDraw);
        $this->assertSame(31, $event->activeDraw->assignments()->count());

        $this->artisan('app:purge-demo-data --force')
            ->assertExitCode(0);

        $this->assertNull(Family::withTrashed()->where('slug', 'familia-valentin-sulca')->first());
    }
}
