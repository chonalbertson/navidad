<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\Wishlist;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wishlist>
 */
class WishlistFactory extends Factory
{
    protected $model = Wishlist::class;

    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'event_id' => function (array $attributes) {
                return Event::factory()->create(['family_id' => $attributes['family_id']])->id;
            },
            'family_member_id' => function (array $attributes) {
                return FamilyMember::factory()->create(['family_id' => $attributes['family_id']])->id;
            },
            'event_participant_id' => function (array $attributes) {
                return EventParticipant::factory()->create([
                    'family_id' => $attributes['family_id'],
                    'event_id' => $attributes['event_id'],
                    'family_member_id' => $attributes['family_member_id'],
                ])->id;
            },
            'title' => 'Mi Lista de Deseos',
            'general_notes' => fake()->optional()->sentence(),
        ];
    }
}
