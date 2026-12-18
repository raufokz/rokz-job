<?php

namespace App\Policies;

use App\Models\JobReport;
use App\Models\User;

/** Reports are read and closed by moderators only; they are made through ReportJob, never edited. */
class JobReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, JobReport $report): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, JobReport $report): bool
    {
        return false;
    }

    public function delete(User $user, JobReport $report): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
