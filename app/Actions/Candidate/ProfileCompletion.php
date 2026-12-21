<?php

namespace App\Actions\Candidate;

use App\Models\CandidateProfile;
use App\Models\User;

/**
 * Ten checks, ten points each. Each missing one is also the next thing to do.
 */
final class ProfileCompletion
{
    /** @param  array<string, bool>  $checks */
    private function __construct(public readonly array $checks) {}

    public static function for(User $user, CandidateProfile $profile): self
    {
        return new self([
            'phone' => filled($user->phone),
            'headline' => filled($profile->headline),
            'summary' => mb_strlen((string) $profile->summary) >= 80,
            'city' => $profile->city_id !== null,
            'category' => $profile->job_category_id !== null,
            'experience' => $profile->experience_level_id !== null,
            'education' => $profile->education_level_id !== null,
            'salary' => $profile->expected_salary !== null,
            'links' => filled($profile->linkedin) || filled($profile->github) || filled($profile->portfolio_url),
            'cv' => $user->resumes()->exists(),
        ]);
    }

    public function percent(): int
    {
        return (int) round(100 * count(array_filter($this->checks)) / max(1, count($this->checks)));
    }

    /** @return list<string> human labels of what is still missing */
    public function missing(): array
    {
        $labels = [
            'phone' => __('Add a phone number'),
            'headline' => __('Write a one-line headline'),
            'summary' => __('Write a short summary (at least 80 characters)'),
            'city' => __('Choose your city'),
            'category' => __('Choose the kind of work you want'),
            'experience' => __('Choose your experience level'),
            'education' => __('Choose your education level'),
            'salary' => __('Add your expected salary'),
            'links' => __('Add a LinkedIn, GitHub or portfolio link'),
            'cv' => __('Build or upload a CV'),
        ];

        return array_values(array_map(fn ($key) => $labels[$key], array_keys(array_filter($this->checks, fn ($ok) => ! $ok))));
    }
}
