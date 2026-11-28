<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WishlistItem>
 */
class WishlistItemFactory extends Factory
{
    protected $model = WishlistItem::class;

    public function definition(): array
    {
        return [
            'family_id' => Family::factory(),
            'wishlist_id' => function (array $attributes) {
                return Wishlist::factory()->create(['family_id' => $attributes['family_id']])->id;
            },
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'image_path' => null,
            'reference_url' => fake()->optional()->url(),
            'priority' => fake()->randomElement(['high', 'medium', 'low']),
            'estimated_price' => fake()->randomFloat(2, 30, 150),
            'comments' => fake()->optional()->sentence(),
            'sort_order' => 0,
        ];
    }
}
