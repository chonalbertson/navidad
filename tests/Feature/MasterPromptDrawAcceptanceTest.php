<?php

namespace Tests\Feature;

use App\Exceptions\ImpossibleDrawException;
use App\Models\Draw;
use App\Models\DrawAssignment;
use App\Models\Event;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\FamilyRelationship;
use App\Models\User;
use App\Services\EventService;
use App\Services\GiftDrawFeasibilityService;
use App\Services\GiftDrawService;
use App\Services\ParticipantService;
use App\Services\RelationshipResolverService;
use App\Services\RelationshipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterPromptDrawAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_mandatory_kinship_and_in_law_restrictions_are_enforced_bidirectionally(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $family->users()->attach($admin->id, ['role' => 'owner']);

        $relationshipService = app(RelationshipService::class);
        $eventService = app(EventService::class);
        $participantService = app(ParticipantService::class);
        $feasibilityService = app(GiftDrawFeasibilityService::class);
        $drawService = app(GiftDrawService::class);

        // Multi-generational family (18 members) covering direct & inferred kinship and in-laws
        $paternalGrandpa = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'AbueloP', 'gender' => 'male', 'generation_level' => -1]);
        $paternalGrandma = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'AbuelaP', 'gender' => 'female', 'generation_level' => -1]);
        $maternalGrandpa = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'AbueloM', 'gender' => 'male', 'generation_level' => -1]);
        $maternalGrandma = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'AbuelaM', 'gender' => 'female', 'generation_level' => -1]);

        $dad = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Papa', 'gender' => 'male', 'generation_level' => 0]);
        $mom = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Mama', 'gender' => 'female', 'generation_level' => 0]);
        $uncleA = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'TioA', 'gender' => 'male', 'generation_level' => 0]);
        $auntA = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'TiaA', 'gender' => 'female', 'generation_level' => 0]);
        $unclePartner = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'ParejaTioA', 'gender' => 'female', 'generation_level' => 0]);
        $uncleB = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'TioB', 'gender' => 'male', 'generation_level' => 0]);
        $uncleBSpouse = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'EsposaTioB', 'gender' => 'female', 'generation_level' => 0]);

        $child1 = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Hijo1', 'gender' => 'male', 'generation_level' => 1]);
        $child2 = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Hija2', 'gender' => 'female', 'generation_level' => 1]);
        $cousinA1 = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'PrimoA1', 'gender' => 'male', 'generation_level' => 1]);
        $cousinB1 = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'PrimoB1', 'gender' => 'male', 'generation_level' => 1]);
        $cousinB2 = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'PrimaB2', 'gender' => 'female', 'generation_level' => 1]);

        $partnerParent = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'SuegroDirecto', 'gender' => 'male', 'generation_level' => -1]);
        $directBrotherInLaw = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'CunadoDirecto', 'gender' => 'male', 'generation_level' => 0]);

        // Spouses and cohabiting partners
        $relationshipService->createBidirectionalRelationship($family, $paternalGrandpa, $paternalGrandma, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($family, $maternalGrandpa, $maternalGrandma, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($family, $dad, $mom, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($family, $uncleA, $unclePartner, RelationshipService::TYPE_PARTNER);
        $relationshipService->createBidirectionalRelationship($family, $uncleB, $uncleBSpouse, RelationshipService::TYPE_SPOUSE);

        // Paternal grandparents -> parents (dad, uncleA, auntA)
        foreach ([$paternalGrandpa, $paternalGrandma] as $gp) {
            $relationshipService->createBidirectionalRelationship($family, $gp, $dad, RelationshipService::TYPE_PARENT);
            $relationshipService->createBidirectionalRelationship($family, $gp, $uncleA, RelationshipService::TYPE_PARENT);
            $relationshipService->createBidirectionalRelationship($family, $gp, $auntA, RelationshipService::TYPE_PARENT);
        }

        // Maternal grandparents -> parents (mom, uncleB)
        foreach ([$maternalGrandpa, $maternalGrandma] as $gp) {
            $relationshipService->createBidirectionalRelationship($family, $gp, $mom, RelationshipService::TYPE_PARENT);
            $relationshipService->createBidirectionalRelationship($family, $gp, $uncleB, RelationshipService::TYPE_PARENT);
        }

        // Direct sibling link (while child1<->child2, mom<->uncleB, dad<->uncleA are inferred via shared parents)
        $relationshipService->createBidirectionalRelationship($family, $dad, $auntA, RelationshipService::TYPE_SIBLING);

        // Parents -> children (grandchildren)
        $relationshipService->createBidirectionalRelationship($family, $dad, $child1, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $mom, $child1, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $dad, $child2, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $mom, $child2, RelationshipService::TYPE_PARENT);

        $relationshipService->createBidirectionalRelationship($family, $uncleA, $cousinA1, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $unclePartner, $cousinA1, RelationshipService::TYPE_PARENT);

        $relationshipService->createBidirectionalRelationship($family, $uncleB, $cousinB1, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $uncleBSpouse, $cousinB1, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $uncleB, $cousinB2, RelationshipService::TYPE_PARENT);
        $relationshipService->createBidirectionalRelationship($family, $uncleBSpouse, $cousinB2, RelationshipService::TYPE_PARENT);

        // Direct uncle_aunt (in addition to inferred uncle_aunt via siblings of parents)
        $relationshipService->createBidirectionalRelationship($family, $uncleBSpouse, $child1, RelationshipService::TYPE_UNCLE_AUNT);

        // Direct grandparent, direct parent_in_law, and direct sibling_in_law (in addition to inferred ones)
        $relationshipService->createBidirectionalRelationship($family, $partnerParent, $cousinA1, RelationshipService::TYPE_GRANDPARENT);
        $relationshipService->createBidirectionalRelationship($family, $partnerParent, $uncleA, RelationshipService::TYPE_PARENT_IN_LAW);
        $relationshipService->createBidirectionalRelationship($family, $directBrotherInLaw, $dad, RelationshipService::TYPE_SIBLING_IN_LAW);

        $allMembers = [
            $paternalGrandpa,
            $paternalGrandma,
            $maternalGrandpa,
            $maternalGrandma,
            $dad,
            $mom,
            $uncleA,
            $auntA,
            $unclePartner,
            $uncleB,
            $uncleBSpouse,
            $child1,
            $child2,
            $cousinA1,
            $cousinB1,
            $cousinB2,
            $partnerParent,
            $directBrotherInLaw,
        ];

        // Default event settings enforce forbid_parent_child, forbid_siblings, forbid_grandparent_grandchild,
        // forbid_spouses, forbid_uncle_nephew, forbid_in_laws = true
        $event = $eventService->createEvent($family, [
            'name' => 'Navidad Multigeneracional',
            'celebration_date' => '2026-12-24 20:00:00',
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        $participantService->syncParticipants(
            $event,
            array_map(static fn (FamilyMember $m): int => (int) $m->id, $allMembers)
        );

        $matrix = $feasibilityService->buildCompatibilityMatrix($event)['matrix'];

        $forbiddenBidirectionalPairs = [
            // Parent <-> Child
            [$dad->id, $child1->id],
            [$mom->id, $child2->id],
            [$paternalGrandpa->id, $dad->id],
            [$maternalGrandma->id, $mom->id],
            [$uncleA->id, $cousinA1->id],
            // Siblings (direct & inferred)
            [$dad->id, $auntA->id],
            [$dad->id, $uncleA->id],
            [$mom->id, $uncleB->id],
            [$child1->id, $child2->id],
            [$cousinB1->id, $cousinB2->id],
            // Grandparent <-> Grandchild (direct & inferred)
            [$partnerParent->id, $cousinA1->id],
            [$paternalGrandpa->id, $child1->id],
            [$paternalGrandma->id, $cousinA1->id],
            [$maternalGrandpa->id, $child2->id],
            [$maternalGrandma->id, $cousinB1->id],
            // Spouses & Cohabiting Partners
            [$paternalGrandpa->id, $paternalGrandma->id],
            [$maternalGrandpa->id, $maternalGrandma->id],
            [$dad->id, $mom->id],
            [$uncleA->id, $unclePartner->id],
            [$uncleB->id, $uncleBSpouse->id],
            // Uncles/Aunts <-> Nephews/Nieces (direct & inferred)
            [$uncleBSpouse->id, $child1->id],
            [$uncleA->id, $child1->id],
            [$auntA->id, $child2->id],
            [$dad->id, $cousinA1->id],
            [$uncleB->id, $child1->id],
            [$mom->id, $cousinB1->id],
            [$mom->id, $cousinB2->id],
            // In-Laws: Parent-in-law <-> Child-in-law (direct & inferred)
            [$partnerParent->id, $uncleA->id],
            [$paternalGrandpa->id, $mom->id],
            [$paternalGrandma->id, $mom->id],
            [$maternalGrandpa->id, $dad->id],
            [$maternalGrandma->id, $dad->id],
            // In-Laws: Sibling-in-law (direct & inferred)
            [$directBrotherInLaw->id, $dad->id],
            [$mom->id, $uncleA->id],
            [$mom->id, $auntA->id],
            [$dad->id, $uncleB->id],
            [$dad->id, $uncleBSpouse->id],
            [$mom->id, $unclePartner->id],
            [$auntA->id, $unclePartner->id],
        ];

        foreach ($forbiddenBidirectionalPairs as [$memberAId, $memberBId]) {
            $this->assertFalse(
                $matrix[$memberAId][$memberBId],
                "Se esperaba bloqueo en matriz para {$memberAId} -> {$memberBId}."
            );
            $this->assertFalse(
                $matrix[$memberBId][$memberAId],
                "Se esperaba bloqueo en matriz para {$memberBId} -> {$memberAId}."
            );
        }

        $draw = $drawService->executeDraw($event, $admin, 202612);

        $this->assertSame('completed', $draw->status);
        $this->assertSame(count($allMembers), $draw->participants_count);
        $this->assertCount(count($allMembers), $draw->assignments);

        $expectedMemberIds = array_map(static fn (FamilyMember $m): int => (int) $m->id, $allMembers);
        $givers = $draw->assignments->pluck('giver_member_id')->map(static fn ($id): int => (int) $id)->all();
        $receivers = $draw->assignments->pluck('receiver_member_id')->map(static fn ($id): int => (int) $id)->all();

        $this->assertCount(count($allMembers), array_unique($givers));
        $this->assertCount(count($allMembers), array_unique($receivers));
        $this->assertSame([], array_diff($expectedMemberIds, $givers));
        $this->assertSame([], array_diff($expectedMemberIds, $receivers));

        $assignedPairs = [];
        foreach ($draw->assignments as $assignment) {
            $giverId = (int) $assignment->giver_member_id;
            $receiverId = (int) $assignment->receiver_member_id;

            $this->assertNotSame($giverId, $receiverId);
            $this->assertTrue($matrix[$giverId][$receiverId], "Asignación prohibida {$giverId} -> {$receiverId}.");
            $assignedPairs["{$giverId}:{$receiverId}"] = true;
        }

        foreach ($forbiddenBidirectionalPairs as [$memberAId, $memberBId]) {
            $this->assertArrayNotHasKey("{$memberAId}:{$memberBId}", $assignedPairs);
            $this->assertArrayNotHasKey("{$memberBId}:{$memberAId}", $assignedPairs);
        }
    }

    public function test_contradictory_family_relationship_graph_blocks_draw_feasibility(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $family->users()->attach($admin->id, ['role' => 'owner']);

        $memberA = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Ana']);
        $memberB = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Beto']);
        $memberC = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Clara']);
        $memberD = FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Diego']);

        // Direct contradictory verified relationships on the same pair (parent + child)
        FamilyRelationship::create([
            'family_id' => $family->id,
            'member_id' => $memberA->id,
            'related_member_id' => $memberB->id,
            'relationship_type' => RelationshipService::TYPE_PARENT,
            'is_direct' => true,
            'is_verified' => true,
        ]);
        FamilyRelationship::create([
            'family_id' => $family->id,
            'member_id' => $memberA->id,
            'related_member_id' => $memberB->id,
            'relationship_type' => RelationshipService::TYPE_CHILD,
            'is_direct' => true,
            'is_verified' => true,
        ]);

        // Ancestor/descendant cycle across verified parent edges
        FamilyRelationship::create([
            'family_id' => $family->id,
            'member_id' => $memberB->id,
            'related_member_id' => $memberC->id,
            'relationship_type' => RelationshipService::TYPE_PARENT,
            'is_direct' => true,
            'is_verified' => true,
        ]);
        FamilyRelationship::create([
            'family_id' => $family->id,
            'member_id' => $memberC->id,
            'related_member_id' => $memberD->id,
            'relationship_type' => RelationshipService::TYPE_PARENT,
            'is_direct' => true,
            'is_verified' => true,
        ]);
        FamilyRelationship::create([
            'family_id' => $family->id,
            'member_id' => $memberD->id,
            'related_member_id' => $memberB->id,
            'relationship_type' => RelationshipService::TYPE_PARENT,
            'is_direct' => true,
            'is_verified' => true,
        ]);

        $resolver = app(RelationshipResolverService::class);
        $graphValidation = $resolver->validateFamilyRelationshipGraph($family);

        $this->assertFalse($graphValidation['valid']);
        $this->assertNotEmpty($graphValidation['contradictions']);

        $event = app(EventService::class)->createEvent($family, [
            'name' => 'Sorteo Con Contradicciones',
            'celebration_date' => '2026-12-24 20:00:00',
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        app(ParticipantService::class)->syncParticipants($event, [
            $memberA->id,
            $memberB->id,
            $memberC->id,
            $memberD->id,
        ]);

        $feasibility = app(GiftDrawFeasibilityService::class)->analyzeFeasibility($event);

        $this->assertFalse($feasibility['feasible']);
        $this->assertFalse($feasibility['graph_validation']['valid']);
        $this->assertContains(
            'relationship_contradiction',
            array_column($feasibility['conflicts'], 'type')
        );

        try {
            app(GiftDrawService::class)->executeDraw($event, $admin, 100);
            $this->fail('Se esperaba ImpossibleDrawException ante contradicciones en el grafo familiar.');
        } catch (ImpossibleDrawException $exception) {
            $this->assertContains(
                'relationship_contradiction',
                array_column($exception->getConflicts(), 'type')
            );
            $this->assertFalse($exception->getFeasibilityReport()['feasible']);
        }

        $this->assertSame(0, Draw::query()->where('event_id', $event->id)->count());
        $this->assertSame(0, DrawAssignment::query()->where('event_id', $event->id)->count());
    }

    public function test_unlinked_participants_generate_non_blocking_warning(): void
    {
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $family->users()->attach($admin->id, ['role' => 'owner']);

        $members = FamilyMember::factory()->count(4)->create([
            'family_id' => $family->id,
            'status' => 'active',
        ]);

        $graphValidation = app(RelationshipResolverService::class)->validateFamilyRelationshipGraph($family);

        $this->assertTrue($graphValidation['valid']);
        $this->assertSame([], $graphValidation['contradictions']);
        $this->assertCount(4, $graphValidation['unlinked_members']);
        $this->assertNotEmpty($graphValidation['warnings']);
        $this->assertSame(
            $members->pluck('id')->sort()->values()->all(),
            collect($graphValidation['unlinked_members'])->pluck('id')->sort()->values()->all()
        );

        $event = app(EventService::class)->createEvent($family, [
            'name' => 'Sorteo Sin Vínculos',
            'celebration_date' => '2026-12-24 20:00:00',
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);

        app(ParticipantService::class)->syncParticipants($event, $members->pluck('id')->all());

        $feasibility = app(GiftDrawFeasibilityService::class)->analyzeFeasibility($event);

        $this->assertTrue($feasibility['feasible']);
        $this->assertNotEmpty($feasibility['warnings']);
        $this->assertStringContainsString('sin relaciones familiares verificadas', $feasibility['warnings'][0]);

        $draw = app(GiftDrawService::class)->executeDraw($event, $admin, 4242);

        $this->assertSame('completed', $draw->status);
        $this->assertCount(4, $draw->assignments);

        $givers = $draw->assignments->pluck('giver_member_id')->map(static fn ($id): int => (int) $id)->all();
        $receivers = $draw->assignments->pluck('receiver_member_id')->map(static fn ($id): int => (int) $id)->all();

        $this->assertCount(4, array_unique($givers));
        $this->assertCount(4, array_unique($receivers));
        foreach ($draw->assignments as $assignment) {
            $this->assertNotSame((int) $assignment->giver_member_id, (int) $assignment->receiver_member_id);
        }
    }

    public function test_repeat_previous_year_rule_blocks_same_recipient_when_feasible_and_relaxes_when_impossible(): void
    {
        $eventService = app(EventService::class);
        $participantService = app(ParticipantService::class);
        $feasibilityService = app(GiftDrawFeasibilityService::class);
        $drawService = app(GiftDrawService::class);

        // Part 1: 4 unrelated participants — blocking 2025 pairs in 2026 is feasible and enforced
        $family = Family::factory()->create();
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $family->users()->attach($admin->id, ['role' => 'owner']);

        $members = FamilyMember::factory()->count(4)->create([
            'family_id' => $family->id,
            'status' => 'active',
        ]);
        $memberIds = $members->pluck('id')->all();

        $event2025 = $eventService->createEvent($family, [
            'name' => 'Navidad 2025',
            'celebration_date' => '2025-12-24 20:00:00',
            'min_budget' => 50,
            'max_budget' => 150,
        ], $admin->id);
        $participantService->syncParticipants($event2025, $memberIds);

        $draw2025 = $drawService->executeDraw($event2025, $admin, 202501);
        $map2025 = [];
        foreach ($draw2025->assignments as $assignment) {
            $map2025[(int) $assignment->giver_member_id] = (int) $assignment->receiver_member_id;
        }

        $event2026 = $eventService->createEvent($family, [
            'name' => 'Navidad 2026',
            'celebration_date' => '2026-12-24 20:00:00',
            'min_budget' => 50,
            'max_budget' => 150,
            'restriction_settings' => [
                'forbid_repeat_previous_year' => true,
            ],
        ], $admin->id);
        $participantService->syncParticipants($event2026, $memberIds);

        $matrixBuild2026 = $feasibilityService->buildCompatibilityMatrix($event2026);
        foreach ($map2025 as $giverId => $receiverId2025) {
            $this->assertFalse($matrixBuild2026['matrix'][$giverId][$receiverId2025]);
            $this->assertSame('restriccion_no_repetir_ano_anterior', $matrixBuild2026['reasons'][$giverId][$receiverId2025]);
        }

        $feasibility2026 = $feasibilityService->analyzeFeasibility($event2026);
        $this->assertTrue($feasibility2026['feasible']);
        $this->assertFalse($feasibility2026['repeat_previous_year_relaxed']);

        $draw2026 = $drawService->executeDraw($event2026, $admin, 202601);
        $this->assertSame('completed', $draw2026->status);
        $this->assertFalse((bool) ($draw2026->restrictions_snapshot['repeat_previous_year_relaxed'] ?? true));

        foreach ($draw2026->assignments as $assignment) {
            $giverId = (int) $assignment->giver_member_id;
            $receiverId = (int) $assignment->receiver_member_id;
            $this->assertNotSame($map2025[$giverId], $receiverId);
        }

        // Part 2: Edge case where spouses + custom pairs leave only 1 valid bijection, forcing automatic relaxation
        $familyTight = Family::factory()->create();
        $adminTight = User::factory()->create(['current_family_id' => $familyTight->id]);
        $familyTight->users()->attach($adminTight->id, ['role' => 'owner']);

        $m1 = FamilyMember::factory()->create(['family_id' => $familyTight->id, 'first_name' => 'M1']);
        $m2 = FamilyMember::factory()->create(['family_id' => $familyTight->id, 'first_name' => 'M2']);
        $m3 = FamilyMember::factory()->create(['family_id' => $familyTight->id, 'first_name' => 'M3']);
        $m4 = FamilyMember::factory()->create(['family_id' => $familyTight->id, 'first_name' => 'M4']);

        $relationshipService = app(RelationshipService::class);
        $relationshipService->createBidirectionalRelationship($familyTight, $m1, $m2, RelationshipService::TYPE_SPOUSE);
        $relationshipService->createBidirectionalRelationship($familyTight, $m3, $m4, RelationshipService::TYPE_SPOUSE);

        $customBlocks = [
            ['giver_member_id' => $m1->id, 'receiver_member_id' => $m4->id, 'is_bidirectional' => false, 'reason' => 'Bloqueo personalizado M1->M4'],
            ['giver_member_id' => $m2->id, 'receiver_member_id' => $m3->id, 'is_bidirectional' => false, 'reason' => 'Bloqueo personalizado M2->M3'],
            ['giver_member_id' => $m3->id, 'receiver_member_id' => $m2->id, 'is_bidirectional' => false, 'reason' => 'Bloqueo personalizado M3->M2'],
            ['giver_member_id' => $m4->id, 'receiver_member_id' => $m1->id, 'is_bidirectional' => false, 'reason' => 'Bloqueo personalizado M4->M1'],
        ];

        $tight2025 = $eventService->createEvent($familyTight, [
            'name' => 'Edición Estrecha 2025',
            'celebration_date' => '2025-12-24 20:00:00',
            'min_budget' => 50,
            'max_budget' => 150,
        ], $adminTight->id);
        $participantService->syncParticipants($tight2025, [$m1->id, $m2->id, $m3->id, $m4->id]);
        $eventService->syncEventRestrictions(
            $tight2025,
            ['forbid_spouses' => true, 'forbid_repeat_previous_year' => false],
            $customBlocks,
            [],
            $adminTight->id
        );

        // Unique valid bijection in 2025: M1->M3, M2->M4, M3->M1, M4->M2
        $tightDraw2025 = $drawService->executeDraw($tight2025->fresh(), $adminTight, 555);
        $tightMap2025 = $tightDraw2025->assignments()->pluck('receiver_member_id', 'giver_member_id')->map(static fn ($id): int => (int) $id)->all();
        $this->assertSame([
            $m1->id => $m3->id,
            $m2->id => $m4->id,
            $m3->id => $m1->id,
            $m4->id => $m2->id,
        ], $tightMap2025);

        $tight2026 = $eventService->createEvent($familyTight, [
            'name' => 'Edición Estrecha 2026',
            'celebration_date' => '2026-12-24 20:00:00',
            'min_budget' => 50,
            'max_budget' => 150,
        ], $adminTight->id);
        $participantService->syncParticipants($tight2026, [$m1->id, $m2->id, $m3->id, $m4->id]);
        $eventService->syncEventRestrictions(
            $tight2026,
            ['forbid_spouses' => true, 'forbid_repeat_previous_year' => true],
            $customBlocks,
            [],
            $adminTight->id
        );

        $tightFeasibility2026 = $feasibilityService->analyzeFeasibility($tight2026->fresh());

        $this->assertTrue($tightFeasibility2026['feasible']);
        $this->assertTrue($tightFeasibility2026['repeat_previous_year_relaxed']);
        $this->assertNotEmpty($tightFeasibility2026['warnings']);
        $this->assertStringContainsString(
            'se relajó automáticamente esa regla conservando todas las restricciones familiares',
            implode(' ', $tightFeasibility2026['warnings'])
        );

        $tightDraw2026 = $drawService->executeDraw($tight2026->fresh(), $adminTight, 777);

        $this->assertSame('completed', $tightDraw2026->status);
        $this->assertTrue((bool) ($tightDraw2026->restrictions_snapshot['repeat_previous_year_relaxed'] ?? false));

        // Kinship (spouses) and custom pair restrictions remained strictly enforced
        $tightMap2026 = $tightDraw2026->assignments()->pluck('receiver_member_id', 'giver_member_id')->map(static fn ($id): int => (int) $id)->all();
        $this->assertSame([
            $m1->id => $m3->id,
            $m2->id => $m4->id,
            $m3->id => $m1->id,
            $m4->id => $m2->id,
        ], $tightMap2026);
    }

    public function test_admin_endpoints_for_restrictions_results_whatsapp_and_yearly_history(): void
    {
        $family = Family::factory()->create(['name' => 'Familia Prueba Endpoint']);
        $admin = User::factory()->create(['current_family_id' => $family->id]);
        $family->users()->attach($admin->id, ['role' => 'owner']);

        $members = collect([
            FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Lucia', 'last_name' => 'Uno', 'phone' => '+51999111222']),
            FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Mateo', 'last_name' => 'Dos', 'phone' => '+51999222333']),
            FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Sofia', 'last_name' => 'Tres', 'phone' => '+51999333444']),
            FamilyMember::factory()->create(['family_id' => $family->id, 'first_name' => 'Lucas', 'last_name' => 'Cuatro', 'phone' => '+51999444555']),
        ]);

        $eventService = app(EventService::class);
        $participantService = app(ParticipantService::class);
        $drawService = app(GiftDrawService::class);

        $event2025 = $eventService->createEvent($family, [
            'name' => 'Navidad 2025',
            'celebration_date' => '2025-12-24 20:00:00',
            'min_budget' => 50,
            'max_budget' => 150,
            'currency' => 'PEN',
        ], $admin->id);
        $participantService->syncParticipants($event2025, $members->pluck('id')->all());
        $drawService->executeDraw($event2025, $admin, 202512);

        $event2026 = $eventService->createEvent($family, [
            'name' => 'Navidad 2026',
            'celebration_date' => '2026-12-24 20:00:00',
            'min_budget' => 80,
            'max_budget' => 200,
            'currency' => 'PEN',
        ], $admin->id);
        $participantService->syncParticipants($event2026, $members->pluck('id')->all());

        $restrictionPayload = [
            'forbid_parent_child' => true,
            'forbid_spouses' => true,
            'forbid_siblings' => true,
            'forbid_grandparent_grandchild' => true,
            'forbid_uncle_nephew' => false,
            'forbid_in_laws' => true,
            'forbid_cousins' => true,
            'forbid_repeat_previous_year' => true,
        ];

        $syncResponse = $this->actingAs($admin)
            ->post(route('admin.events.restrictions.sync', $event2026), $restrictionPayload);

        $syncResponse->assertRedirect(route('admin.events.restrictions', $event2026));

        $event2026->refresh();
        foreach ($restrictionPayload as $key => $expectedValue) {
            $this->assertSame($expectedValue, $event2026->restriction_settings[$key] ?? null);
        }

        $expectedRuleTypes = [
            'parent_child' => true,
            'spouses' => true,
            'siblings' => true,
            'grandparent_grandchild' => true,
            'uncle_nephew' => false,
            'in_laws' => true,
            'cousins' => true,
            'repeat_previous_year' => true,
        ];

        foreach ($expectedRuleTypes as $ruleType => $isActive) {
            $this->assertDatabaseHas('event_restrictions', [
                'family_id' => $family->id,
                'event_id' => $event2026->id,
                'rule_type' => $ruleType,
                'is_exception' => false,
                'is_active' => $isActive,
            ]);
        }

        $executeResponse = $this->actingAs($admin)
            ->post(route('admin.events.draw.execute', $event2026));

        $executeResponse->assertRedirect(route('admin.events.results', $event2026));
        $this->assertInstanceOf(Draw::class, $event2026->fresh()->activeDraw);

        $resultsResponse = $this->actingAs($admin)
            ->get(route('admin.events.results', $event2026));

        $resultsResponse->assertOk();
        $resultsResponse->assertSee('https://wa.me/', false);
        $resultsResponse->assertSee('¡Hola!', false);
        $resultsResponse->assertSee('Presupuesto:', false);
        $resultsResponse->assertSee('Fecha del intercambio:', false);

        $historyResponse = $this->actingAs($admin)
            ->get(route('admin.events.history'));

        $historyResponse->assertOk();
        $historyResponse->assertSee('Navidad 2025', false);
        $historyResponse->assertSee('Navidad 2026', false);
        $historyResponse->assertSee('Año 2025', false);
        $historyResponse->assertSee('Año 2026', false);
        $historyResponse->assertSee('Completado', false);
        $historyResponse->assertSee('0 destinatarios repetidos vs edición anterior (Navidad 2025)', false);
        $historyResponse->assertSee('Primera edición con sorteo completado', false);
    }
}
