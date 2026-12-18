<?php

namespace App\Policies;

use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    /** The admin company list. */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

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

    /** Companies are only created by employer registration. */
    public function create(User $user): bool
    {
        return false;
    }

    /** Never hard-delete from the admin panel; suspend instead. */
    public function delete(User $user, Company $company): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
