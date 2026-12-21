<?php

namespace App\Actions\Candidate;

use App\Enums\Availability;
use App\Enums\ProfileVisibility;
use App\Models\CandidateProfile;
use App\Models\City;
use App\Models\User;
use Illuminate\Validation\Rule;

class UpdateCandidateProfile
{
    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'],
            'headline' => ['nullable', 'string', 'max:120'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')],
            'job_category_id' => ['nullable', 'integer', Rule::exists('job_categories', 'id')],
            'experience_level_id' => ['nullable', 'integer', Rule::exists('experience_levels', 'id')],
            'education_level_id' => ['nullable', 'integer', Rule::exists('education_levels', 'id')],
            'total_experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
            'expected_salary' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'salary_currency' => ['required', Rule::in(['PKR', 'USD'])],
            'notice_period_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'availability' => ['required', Rule::enum(Availability::class)],
            'linkedin' => ['nullable', 'url:https', 'max:255'],
            'github' => ['nullable', 'url:https', 'max:255'],
            'portfolio_url' => ['nullable', 'url:http,https', 'max:255'],
            'visibility' => ['required', Rule::enum(ProfileVisibility::class)],
            'is_open_to_work' => ['boolean'],
        ];
    }

    /** @param  array<string, mixed>  $data */
    public function handle(User $user, array $data): CandidateProfile
    {
        $user->forceFill(['name' => trim($data['name']), 'phone' => $this->blank($data['phone'] ?? null)])->save();

        $profile = $user->candidateProfile ?? $user->candidateProfile()->make();

        $profile->fill([
            'headline' => $this->blank($data['headline'] ?? null),
            'summary' => $this->blank($data['summary'] ?? null),
            'city_id' => $data['city_id'] ?: null,
            'country_id' => $data['city_id'] ? City::query()->whereKey($data['city_id'])->value('country_id') : null,
            'job_category_id' => $data['job_category_id'] ?: null,
            'experience_level_id' => $data['experience_level_id'] ?: null,
            'education_level_id' => $data['education_level_id'] ?: null,
            'total_experience_years' => (int) ($data['total_experience_years'] ?? 0),
            'expected_salary' => $data['expected_salary'] ?: null,
            'salary_currency' => $data['salary_currency'],
            'notice_period_days' => (int) ($data['notice_period_days'] ?? 0),
            'availability' => $data['availability'],
            'linkedin' => $this->blank($data['linkedin'] ?? null),
            'github' => $this->blank($data['github'] ?? null),
            'portfolio_url' => $this->blank($data['portfolio_url'] ?? null),
            'visibility' => $data['visibility'],
            'is_open_to_work' => (bool) ($data['is_open_to_work'] ?? false),
        ]);

        $profile->profile_completion = ProfileCompletion::for($user, $profile)->percent();
        $profile->save();

        return $profile;
    }

    private function blank(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
