<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function view(User $user, Company $company): bool
    {
        return $user->isAdmin() || $user->isStaffOf($company->id);
    }

    /** Company details and settings. Owner only. */
    public function update(User $user, Company $company): bool
    {
        return $user->isEmployer() && $user->roleAtCompany($company->id) === 'owner';
    }

    /** Verify, change trust tier, suspend. Admin only. */
    public function moderate(User $user, Company $company): bool
    {
        return $user->isAdmin();
    }
}
