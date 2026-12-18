<?php

namespace Database\Factories;

use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Testing and local only.
 *
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return ['name' => fake()->unique()->country(), 'iso2' => fake()->unique()->lexify('??'), 'currency' => 'PKR'];
    }
}
