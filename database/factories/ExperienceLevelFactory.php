<?php

namespace Database\Factories;

use App\Models\ExperienceLevel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Testing and local only.
 *
 * @extends Factory<ExperienceLevel>
 */
class ExperienceLevelFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return ['name' => Str::title($name), 'slug' => Str::slug($name)];
    }
}
