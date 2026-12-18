<?php

namespace App\Services;

use App\Models\Job;
use App\Support\RichText;

/**
 * The posting wizard's quality meter: 0-100 from what the job actually says.
 * Each missing item comes with the fix, so the meter is never just a number.
 */
class JobQualityService
{
    /** @return array{score: int, missing: list<string>} */
    public function assess(Job $job): array
    {
        $checks = [
            [10, mb_strlen((string) $job->title) >= 10, __('Use a specific title, such as "Senior Laravel Developer".')],
            [25, RichText::textLength($job->description) >= 400, __('Write at least 400 characters in the description.')],
            [15, RichText::textLength($job->responsibilities) >= 60, __('List the main responsibilities.')],
            [15, RichText::textLength($job->requirements) >= 60, __('List the requirements.')],
            [10, RichText::textLength($job->benefits) >= 20, __('Add the benefits you offer.')],
            [25, ! $job->hide_salary && $job->salary_min !== null, __('Show the salary range.')],
        ];

        $score = 0;
        $missing = [];

        foreach ($checks as [$points, $passed, $fix]) {
            $passed ? $score += $points : $missing[] = $fix;
        }

        return ['score' => $score, 'missing' => $missing];
    }
}
