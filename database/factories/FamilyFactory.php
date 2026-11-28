<?php

namespace Database\Factories;

use App\Models\Family;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Family>
 */
class FamilyFactory extends Factory
{
    protected $model = Family::class;

    public function definition(): array
    {
        $name = 'Familia '.fake()->lastName().' '.fake()->lastName();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'logo_path' => null,
            'cover_photo_path' => null,
            'description' => fake()->sentence(),
            'settings' => [
                'theme' => 'festive-red-gold',
                'allow_minor_participation' => true,
            ],
            'timezone' => 'America/Lima',
            'currency' => 'PEN',
            'status' => 'active',
        ];
    }
}
