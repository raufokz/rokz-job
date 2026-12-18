<?php

namespace Database\Factories;

use App\Enums\ResumeType;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Testing and local only.
 *
 * @extends Factory<Resume>
 */
class ResumeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->candidate(),
            'title' => 'CV',
            'type' => ResumeType::BUILT,
        ];
    }
}
