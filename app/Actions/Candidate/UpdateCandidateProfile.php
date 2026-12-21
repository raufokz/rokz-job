<?php

namespace App\Actions\Candidate;

use App\Enums\Availability;
use App\Enums\ProfileVisibility;
use App\Models\CandidateProfile;
use App\Models\City;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Saves one form step of the candidate profile editor. Every field is optional:
 * a candidate can stop after any step and come back later.
 */
class UpdateCandidateProfile
{
    public const BASICS = 1;

    public const WORK = 2;

    /** Experience, education, projects, certifications, languages and skills: saved by ProfileEntries and CandidateSkills. */
    public const BACKGROUND = 3;

    public const PREFERENCES = 4;

    public const PRIVACY = 5;

    public const STEPS = 5;

    /** @return array<string, mixed> */
    public static function rules(int $step): array
    {
        return match ($step) {
            self::BASICS => [
                'name' => ['required', 'string', 'min:2', 'max:120'],
                'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'],
                'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')],
                'headline' => ['nullable', 'string', 'max:120'],
            ],
            self::WORK => [
                'summary' => ['nullable', 'string', 'max:2000'],
                'job_category_id' => ['nullable', 'integer', Rule::exists('job_categories', 'id')],
                'experience_level_id' => ['nullable', 'integer', Rule::exists('experience_levels', 'id')],
                'education_level_id' => ['nullable', 'integer', Rule::exists('education_levels', 'id')],
                'total_experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
                'linkedin' => ['nullable', 'url:https', 'max:255'],
                'github' => ['nullable', 'url:https', 'max:255'],
                'portfolio_url' => ['nullable', 'url:http,https', 'max:255'],
            ],
            self::PREFERENCES => [
                'expected_salary' => ['nullable', 'integer', 'min:0', 'max:100000000'],
                'salary_currency' => ['required', Rule::in(['PKR', 'USD'])],
                'notice_period_days' => ['nullable', 'integer', 'min:0', 'max:365'],
                'availability' => ['required', Rule::enum(Availability::class)],
                'is_open_to_work' => ['boolean'],
            ],
            self::PRIVACY => [
                'visibility' => ['required', Rule::enum(ProfileVisibility::class)],
            ],
            self::BACKGROUND => [],
            default => throw new \InvalidArgumentException("Unknown profile step {$step}."),
        };
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'phone.regex' => __('Use digits, spaces and + ( ) -, for example +92 300 1234567.'),
            'linkedin.url' => __('Paste the full link, starting with https://'),
            'github.url' => __('Paste the full link, starting with https://'),
            'portfolio_url.url' => __('Paste the full link, starting with https:// or http://'),
        ];
    }

    /** @param  array<string, mixed>  $data */
    public function handle(User $user, int $step, array $data): CandidateProfile
    {
        if (! $user->isCandidate()) {
            throw new AuthorizationException(__('Only candidates have a profile.'));
        }

        if ($step === self::BACKGROUND) {
            throw new \InvalidArgumentException('Profile sections are saved by ProfileEntries and CandidateSkills.');
        }

        $data = Validator::make($data, self::rules($step), self::messages())->validate();
        $profile = $user->candidateProfile ?? $user->candidateProfile()->make();

        match ($step) {
            self::BASICS => $this->basics($user, $profile, $data),
            self::WORK => $profile->fill([
                'summary' => $this->text($data['summary'] ?? null),
                'job_category_id' => $data['job_category_id'] ?? null,
                'experience_level_id' => $data['experience_level_id'] ?? null,
                'education_level_id' => $data['education_level_id'] ?? null,
                'total_experience_years' => (int) ($data['total_experience_years'] ?? 0),
                'linkedin' => $this->text($data['linkedin'] ?? null),
                'github' => $this->text($data['github'] ?? null),
                'portfolio_url' => $this->text($data['portfolio_url'] ?? null),
            ]),
            self::PREFERENCES => $profile->fill([
                'expected_salary' => $data['expected_salary'] ?? null,
                'salary_currency' => $data['salary_currency'],
                'notice_period_days' => (int) ($data['notice_period_days'] ?? 0),
                'availability' => $data['availability'],
                'is_open_to_work' => (bool) ($data['is_open_to_work'] ?? false),
            ]),
            self::PRIVACY => $profile->fill(['visibility' => $data['visibility']]),
            default => throw new \InvalidArgumentException("Unknown profile step {$step}."),
        };

        $profile->profile_completion = ProfileCompletion::for($user, $profile)->percent();
        $profile->save();

        return $profile;
    }

    /** @param  array<string, mixed>  $data */
    private function basics(User $user, CandidateProfile $profile, array $data): void
    {
        $user->forceFill(['name' => trim($data['name']), 'phone' => $this->text($data['phone'] ?? null)])->save();

        $cityId = $data['city_id'] ?? null;
        $profile->fill([
            'headline' => $this->text($data['headline'] ?? null),
            'city_id' => $cityId,
            'country_id' => $cityId ? City::query()->whereKey($cityId)->value('country_id') : null,
        ]);
    }

    private function text(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
