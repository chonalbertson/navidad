<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Family;
use App\Models\GiftBudget;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GiftBudget>
 */
class GiftBudgetFactory extends Factory
{
    protected $model = GiftBudget::class;

    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'event_id' => function (array $attributes) {
                return Event::factory()->create(['family_id' => $attributes['family_id']])->id;
            },
            'min_amount' => 50.00,
            'max_amount' => 150.00,
            'recommended_amount' => 100.00,
            'currency' => 'PEN',
            'comments' => 'Presupuesto sugerido para la familia.',
        ];
    }
}
