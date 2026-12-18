<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Job;
use App\Models\Resume;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Testing and local only. Pass job_id and resume_id; user_id and company_id follow from them.
 *
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'job_id' => Job::factory()->approved(),
            'resume_id' => Resume::factory(),
            'user_id' => fn (array $a) => Resume::query()->find($a['resume_id'])->user_id,
            'company_id' => fn (array $a) => Job::query()->withoutGlobalScopes()->find($a['job_id'])->company_id,
            'status' => ApplicationStatus::APPLIED,
        ];
    }
}
