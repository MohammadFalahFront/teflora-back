<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Child;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Child> */
class ChildFactory extends Factory
{
    public function definition(): array
    {
        return [
            'guardian_id' => User::factory()->parent(),
            'first_name' => fake()->randomElement(['يزن', 'لين', 'كريم', 'سلمى']),
            'date_of_birth' => fake()->dateTimeBetween('-8 years', '-1 year')->format('Y-m-d'),
            'gender' => fake()->randomElement(Gender::cases()),
            'birth_place' => 'عمّان',
            'national_id' => (string) fake()->unique()->numerify('##########'),
            'nationality' => 'أردني',
            'address' => 'عمّان - الجبيهة',
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (Child $child) => $child->update(['file_no' => sprintf('C-%05d', $child->id)]));
    }
}
