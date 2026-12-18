<?php

namespace Database\Factories;

use App\Enums\JobStatus;
use App\Models\City;
use App\Models\Company;
use App\Models\EducationLevel;
use App\Models\ExperienceLevel;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Testing and local only. Never seed these into production.
 *
 * @extends Factory<Job>
 */
class JobFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $title = fake()->jobTitle();

        return [
            'company_id' => Company::factory(),
            'created_by' => fn (array $attributes) => Company::query()->find($attributes['company_id'])->owner_id,
            'title' => $title,
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'description' => '<p>'.fake()->paragraph().'</p>',
            'job_category_id' => JobCategory::factory(),
            'job_type_id' => JobType::factory(),
            'experience_level_id' => ExperienceLevel::factory(),
            'education_level_id' => EducationLevel::factory(),
            'city_id' => City::factory(),
            'country_id' => fn (array $attributes) => City::query()->find($attributes['city_id'])->country_id,
            'status' => JobStatus::DRAFT,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['status' => JobStatus::APPROVED, 'published_at' => now()]);
    }
}
