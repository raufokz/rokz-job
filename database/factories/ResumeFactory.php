<?php

namespace Database\Factories;

use App\Enums\ResumeType;
use App\Models\Resume;
use App\Models\User;
use App\Support\ResumeContent;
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
            'type' => ResumeType::UPLOADED,
        ];
    }

    /** Made in the CV builder, with the least it needs to be sent. */
    public function built(array $content = []): static
    {
        return $this->state(['type' => ResumeType::BUILT, 'template_key' => 'classic', 'content' => ResumeContent::shape([
            'personal' => ['name' => 'Sana Khan', 'email' => 'sana@example.com'],
            'skills' => ['Bookkeeping'],
            ...$content,
        ])]);
    }
}
