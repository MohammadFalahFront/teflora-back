<?php

namespace Database\Factories;

use App\Models\Specialization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Specialization>
 */
class SpecializationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => ['ar' => 'تخصص '.fake()->unique()->numberBetween(1, 9999), 'en' => fake()->words(2, true)],
            'color' => fake()->hexColor(),
            'is_active' => true,
        ];
    }
}
