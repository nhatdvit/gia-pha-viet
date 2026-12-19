<?php

namespace Database\Factories;

use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        $year = fake()->numberBetween(1930, 2000);

        return [
            'full_name' => fake()->name(),
            'gender' => fake()->randomElement(['male', 'female']),
            'generation' => fake()->numberBetween(1, 8),
            'birth_date' => "$year-01-01",
            'birth_precision' => 'year',
            'status' => 'living',
            'hometown' => fake()->city(),
            'privacy_level' => 'private',
        ];
    }

    public function deceased(?int $year = null): static
    {
        return $this->state(fn () => [
            'status' => 'deceased',
            'death_date' => ($year ?? 2010).'-01-01',
            'death_precision' => 'year',
        ]);
    }
}
