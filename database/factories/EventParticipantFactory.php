<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\Family;
use App\Models\FamilyMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EventParticipant>
 */
class EventParticipantFactory extends Factory
{
    protected $model = EventParticipant::class;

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
            'status' => 'confirmed',
            'confirmed_at' => now(),
            'has_revealed' => false,
            'first_revealed_at' => null,
            'reveal_count' => 0,
            'notes' => null,
        ];
    }
}
