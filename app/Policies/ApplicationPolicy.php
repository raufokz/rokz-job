<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    /** The applicant, staff of the company applied to, or an admin. */
    public function view(User $user, Application $application): bool
    {
        return $user->id === $application->user_id
            || $user->isStaffOf($application->company_id)
            || $user->isAdmin();
    }

    /** Move an application through the pipeline. Owners and recruiters only. */
    public function changeStatus(User $user, Application $application): bool
    {
        return $user->canManageHiringAt($application->company_id);
    }

    /** Only the applicant can withdraw their own application. */
    public function withdraw(User $user, Application $application): bool
    {
        return $user->id === $application->user_id;
    }
}
