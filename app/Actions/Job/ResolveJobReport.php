<?php

namespace App\Actions\Job;

use App\Enums\JobReportStatus;
use App\Models\JobReport;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** A moderator closes a report: resolved (acted on) or dismissed (nothing wrong). */
class ResolveJobReport
{
    public function resolve(JobReport $report, User $moderator): JobReport
    {
        return $this->close($report, $moderator, JobReportStatus::RESOLVED);
    }

    public function dismiss(JobReport $report, User $moderator): JobReport
    {
        return $this->close($report, $moderator, JobReportStatus::DISMISSED);
    }

    private function close(JobReport $report, User $moderator, JobReportStatus $status): JobReport
    {
        $job = $report->job;
        abort_if($job === null, 404);
        Gate::forUser($moderator)->authorize('moderate', $job);

        if (! $report->status->isOpen()) {
            throw ValidationException::withMessages(['status' => __('This report is already closed.')]);
        }

        $report->forceFill(['status' => $status, 'handled_by' => $moderator->id, 'handled_at' => now()])->save();

        activity('jobs')->performedOn($job)->causedBy($moderator)
            ->withProperties(['report_id' => $report->id])
            ->log($status === JobReportStatus::RESOLVED ? 'report resolved' : 'report dismissed');

        return $report;
    }
}
