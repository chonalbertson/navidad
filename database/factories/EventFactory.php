<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Family;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $name = 'Intercambio Navideño '.fake()->year();

        return [
            'family_id' => Family::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'event_type' => 'christmas',
            'description' => 'Intercambio familiar de regalos y celebración especial.',
            'cover_image_path' => null,
            'celebration_date' => now()->addDays(25),
            'opens_at' => now()->subDay(),
            'registration_deadline' => now()->addDays(10),
            'timezone' => 'America/Lima',
            'min_budget' => 50.00,
            'max_budget' => 150.00,
            'currency' => 'PEN',
            'max_participants' => 50,
            'status' => 'open',
            'restriction_settings' => [
                'forbid_parent_child' => false,
                'forbid_siblings' => false,
                'forbid_spouses' => false,
                'forbid_grandparent_grandchild' => false,
                'forbid_uncle_nephew' => false,
                'forbid_cousins' => false,
            ],
            'reveal_settings' => [
                'snow_effect' => true,
                'music_enabled' => true,
                'allow_secret_messages' => true,
                'whatsapp_notifications' => false,
            ],
            'is_locked' => false,
        ];
    }
}
