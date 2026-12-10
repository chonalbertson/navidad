<?php

namespace Tests\Feature;

use App\Models\Draw;
use App\Models\EventParticipant;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use App\Services\AccessCodeService;
use App\Services\EventService;
use App\Services\GiftDrawService;
use App\Services\ParticipantService;
use App\Services\WishlistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResetEventDrawCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_draw_command_annuls_active_draw_preserves_wishes_and_syncs_all_active_members(): void
    {
        $family = Family::factory()->create([
            'name' => 'Familia Valentín Sulca',
            'slug' => 'familia-valentin-sulca',
            'status' => 'active',
        ]);

        $admin = User::factory()->create([
            'current_family_id' => $family->id,
            'is_super_admin' => true,
        ]);
        $family->users()->attach($admin->id, ['role' => 'owner']);

        $memberA = FamilyMember::factory()->create(['family_id' => $family->id, 'status' => 'active']);
        $memberB = FamilyMember::factory()->create(['family_id' => $family->id, 'status' => 'active']);
        $memberC = FamilyMember::factory()->create(['family_id' => $family->id, 'status' => 'active']);

        $eventService = app(EventService::class);
        $participantService = app(ParticipantService::class);
        $accessCodeService = app(AccessCodeService::class);
        $wishlistService = app(WishlistService::class);
        $giftDrawService = app(GiftDrawService::class);

        $event = $eventService->createEvent($family, [
            'name' => 'Intercambio Navidad 2026',
            'celebration_date' => '2026-12-24 21:00:00',
            'min_budget' => 50,
            'max_budget' => 100,
            'status' => EventService::STATUS_READY,
        ], $admin->id);

        $participants = $participantService->syncParticipants($event, [$memberA->id, $memberB->id]);
        foreach ($participants as $participant) {
            $accessCodeService->generateCodeForParticipant($participant, $admin);
        }

        $wishlistService->addItem($participants->first(), [
            'name' => 'Cafetera',
            'priority' => WishlistService::PRIORITY_HIGH,
            'estimated_price' => 80,
        ]);

        $draw = $giftDrawService->executeDraw($event, $admin, 123456);
        $giftDrawService->revealAssignmentForParticipant($participants->first());

        $this->artisan('app:reset-draw', ['--force' => true])
            ->assertSuccessful();

        $event->refresh();
        $draw->refresh();

        $this->assertSame(EventService::STATUS_READY, $event->status);
        $this->assertFalse((bool) $event->is_locked);
        $this->assertSame('annulled', $draw->status);
        $this->assertNull($event->activeDraw);

        $this->assertDatabaseCount('event_participants', 3);
        $this->assertSame(
            3,
            EventParticipant::query()
                ->where('event_id', $event->id)
                ->where('status', ParticipantService::STATUS_CONFIRMED)
                ->where('has_revealed', false)
                ->where('reveal_count', 0)
                ->count()
        );

        $this->assertDatabaseHas('wishlist_items', ['name' => 'Cafetera']);
        $this->assertTrue(
            EventParticipant::query()
                ->where('event_id', $event->id)
                ->where('family_member_id', $memberC->id)
                ->firstOrFail()
                ->activeAccessCode()
                ->exists()
        );
        $this->assertSame(0, Draw::query()->where('event_id', $event->id)->where('status', 'completed')->count());
    }
}
