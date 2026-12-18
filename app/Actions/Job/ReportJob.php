<?php

namespace App\Actions\Job;

use App\Enums\JobReportReason;
use App\Enums\JobReportStatus;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Anyone signed in can flag a job for moderators; once per job, a few times an hour. */
class ReportJob
{
    public const PER_HOUR = 10;

    /** @return array<string, list<mixed>> */
    public static function rules(): array
    {
        return [
            'reason' => ['required', Rule::enum(JobReportReason::class)],
            'description' => ['nullable', 'required_if:reason,'.JobReportReason::OTHER->value, 'string', 'min:10', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'reason.required' => __('Choose what is wrong with this job.'),
            'reason.enum' => __('Choose what is wrong with this job.'),
            'description.required_if' => __('Tell us what is wrong, so a moderator can check it.'),
            'description.min' => __('Add a little more detail: at least 10 characters.'),
            'description.max' => __('Keep the details under 1,000 characters.'),
        ];
    }

    public function handle(User $reporter, Job $job, JobReportReason $reason, ?string $description): JobReport
    {
        if ($reporter->primaryCompany()?->id === $job->company_id) {
            throw ValidationException::withMessages(['reason' => __('You cannot report your own company\'s job.')]);
        }

        if (JobReport::query()->where('job_id', $job->id)->where('reported_by', $reporter->id)->exists()) {
            throw ValidationException::withMessages(['reason' => __('You have already reported this job. A moderator will look at it.')]);
        }

        $key = 'job-report:user:'.$reporter->id;
        if (RateLimiter::tooManyAttempts($key, self::PER_HOUR)) {
            throw ValidationException::withMessages(['reason' => __('You have sent many reports this hour. Try again later.')]);
        }
        RateLimiter::hit($key, 3600);

        $report = new JobReport([
            'reason_code' => $reason,
            'description' => $description !== null && trim($description) !== '' ? trim($description) : null,
        ]);
        $report->forceFill([
            'job_id' => $job->id,
            'reported_by' => $reporter->id,
            'status' => JobReportStatus::PENDING,
        ])->save();

        activity('jobs')->performedOn($job)->causedBy($reporter)
            ->withProperties(['reason' => $reason->value, 'report_id' => $report->id])
            ->log('reported');

        return $report;
    }
}
