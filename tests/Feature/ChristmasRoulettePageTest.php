<?php

namespace Tests\Feature;

use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChristmasRoulettePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_welcome_page_hides_roulette_button_and_guest_cannot_access_roulette(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('SORTEAR LA CASA', false)
            ->assertDontSee(route('roulette'), false);

        $this->get(route('roulette'))
            ->assertRedirect(route('login'));
    }

    public function test_roulette_page_lists_the_active_family_members(): void
    {
        $family = Family::factory()->create(['status' => 'active']);
        $user = User::factory()->create(['current_family_id' => $family->id]);
        $family->users()->attach($user->id, ['role' => 'owner']);

        $member = FamilyMember::factory()->create([
            'family_id' => $family->id,
            'first_name' => 'Rosa',
            'last_name' => 'Valentín',
            'nickname' => 'Rosita',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->get(route('roulette'));

        $response->assertOk();
        $response->assertSee('Elige quiénes participan', false);
        $response->assertSee('Rosa Valent', false);
        $response->assertSee('Rosita', false);
        $response->assertSee('id="roulette-canvas"', false);
    }

    public function test_roulette_marks_only_family_surname_siblings_as_default_participants(): void
    {
        $family = Family::factory()->create([
            'name' => 'Familia Valentín Sulca',
            'status' => 'active',
        ]);
        $user = User::factory()->create(['current_family_id' => $family->id]);
        $family->users()->attach($user->id, ['role' => 'owner']);

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'first_name' => 'Ana',
            'last_name' => 'Valentín Sulca',
            'status' => 'active',
        ]);

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'first_name' => 'Luis',
            'last_name' => 'Valentín Magno',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->get(route('roulette'));

        $response->assertOk();

        $members = collect($response->viewData('familyMembers'));

        $this->assertTrue($members->firstWhere('name', 'Ana Valentín Sulca')['is_sibling']);
        $this->assertFalse($members->firstWhere('name', 'Luis Valentín Magno')['is_sibling']);
    }

    public function test_admin_navigation_links_to_the_christmas_roulette(): void
    {
        $family = Family::factory()->create(['status' => 'active']);
        $user = User::factory()->create(['current_family_id' => $family->id]);
        $family->users()->attach($user->id, ['role' => 'owner']);

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Sorteo de Casa (Ruleta)', false);
        $response->assertSee(route('roulette'), false);
    }

    public function test_roulette_page_ignores_members_without_active_status(): void
    {
        $family = Family::factory()->create(['status' => 'active']);
        $user = User::factory()->create(['current_family_id' => $family->id]);
        $family->users()->attach($user->id, ['role' => 'owner']);

        FamilyMember::factory()->create([
            'family_id' => $family->id,
            'first_name' => 'Integrante',
            'last_name' => 'Inactivo',
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($user)->get(route('roulette'));

        $response->assertOk();
        $response->assertDontSee('Integrante Inactivo', false);
    }

    public function test_roulette_page_still_renders_when_no_family_exists(): void
    {
        $user = User::factory()->create(['is_super_admin' => true, 'current_family_id' => null]);

        $response = $this->actingAs($user)->get(route('roulette'));

        $response->assertOk();
        $response->assertSee('Agregar otra casa o integrante', false);
    }
}
