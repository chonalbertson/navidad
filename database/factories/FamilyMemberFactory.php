<?php

namespace Database\Factories;

use App\Models\Family;
use App\Models\FamilyMember;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FamilyMember>
 */
class FamilyMemberFactory extends Factory
{
    protected $model = FamilyMember::class;

    public function definition(): array
    {
        $firstName = fake()->firstName();

        return [
            'family_id' => Family::factory(),
            'first_name' => $firstName,
            'last_name' => fake()->lastName().' '.fake()->lastName(),
            'nickname' => $firstName,
            'gender' => fake()->randomElement(['male', 'female']),
            'photo_path' => null,
            'birth_date' => fake()->dateTimeBetween('-65 years', '-18 years')->format('Y-m-d'),
            'email' => fake()->optional(0.5)->safeEmail(),
            'phone' => fake()->optional(0.7)->numerify('+519########'),
            'bio' => fake()->optional(0.4)->sentence(),
            'is_minor' => false,
            'guardian_member_id' => null,
            'generation_level' => fake()->randomElement([-1, 0, 1]),
            'tree_position_x' => null,
            'tree_position_y' => null,
            'status' => 'active',
        ];
    }

    public function minor(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_minor' => true,
            'birth_date' => fake()->dateTimeBetween('-16 years', '-5 years')->format('Y-m-d'),
            'generation_level' => 1,
        ]);
    }
}
