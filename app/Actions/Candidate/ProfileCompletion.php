<?php

namespace App\Actions\Candidate;

use App\Models\CandidateProfile;
use App\Models\User;

/**
 * Ten checks, ten points each. Each missing one is also the next thing to do,
 * and knows which profile step (or the CV page) fixes it.
 */
final class ProfileCompletion
{
    /** Which profile step holds each check; null means the CV page. */
    private const STEP = [
        'phone' => UpdateCandidateProfile::BASICS,
        'city' => UpdateCandidateProfile::BASICS,
        'headline' => UpdateCandidateProfile::BASICS,
        'summary' => UpdateCandidateProfile::WORK,
        'category' => UpdateCandidateProfile::WORK,
        'experience' => UpdateCandidateProfile::WORK,
        'education' => UpdateCandidateProfile::WORK,
        'links' => UpdateCandidateProfile::WORK,
        'salary' => UpdateCandidateProfile::PREFERENCES,
        'cv' => null,
    ];

    /** @param  array<string, bool>  $checks */
    private function __construct(public readonly array $checks) {}

    /** A candidate with no profile row yet scores against an empty one. */
    public static function for(User $user, ?CandidateProfile $profile): self
    {
        $profile ??= new CandidateProfile;

        return new self([
            'phone' => filled($user->phone),
            'city' => $profile->city_id !== null,
            'headline' => filled($profile->headline),
            'summary' => mb_strlen((string) $profile->summary) >= 80,
            'category' => $profile->job_category_id !== null,
            'experience' => $profile->experience_level_id !== null,
            'education' => $profile->education_level_id !== null,
            'links' => filled($profile->linkedin) || filled($profile->github) || filled($profile->portfolio_url),
            'salary' => $profile->expected_salary !== null,
            'cv' => $user->resumes()->exists(),
        ]);
    }

    public function percent(): int
    {
        return (int) round(100 * count(array_filter($this->checks)) / max(1, count($this->checks)));
    }

    /** @return list<array{key: string, label: string, step: int|null}> what is still missing, in step order */
    public function missing(): array
    {
        $labels = [
            'phone' => __('Add a phone number'),
            'city' => __('Choose your city'),
            'headline' => __('Write a one-line headline'),
            'summary' => __('Write a short summary (at least 80 characters)'),
            'category' => __('Choose the kind of work you want'),
            'experience' => __('Choose your experience level'),
            'education' => __('Choose your education level'),
            'links' => __('Add a LinkedIn, GitHub or portfolio link'),
            'salary' => __('Add your expected salary'),
            'cv' => __('Build or upload a CV'),
        ];

        $missing = [];
        foreach ($this->checks as $key => $ok) {
            if (! $ok) {
                $missing[] = ['key' => $key, 'label' => $labels[$key], 'step' => self::STEP[$key]];
            }
        }

        return $missing;
    }
}
