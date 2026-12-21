<?php

namespace App\Actions\Candidate;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A candidate's company block list: blocked companies never see their profile or CVs. */
class BlockCompany
{
    public const MAX = 50;

    public function block(User $candidate, Company $company): void
    {
        if ($company->status !== CompanyStatus::APPROVED) {
            throw ValidationException::withMessages(['blockSearch' => __('That company cannot be found.')]);
        }

        if ($this->ids($candidate)->count() >= self::MAX) {
            throw ValidationException::withMessages(['blockSearch' => __('You can block up to :max companies.', ['max' => self::MAX])]);
        }

        DB::table('candidate_company_blocks')->insertOrIgnore([
            'user_id' => $candidate->id,
            'company_id' => $company->id,
            'created_at' => now(),
        ]);
    }

    public function unblock(User $candidate, int $companyId): void
    {
        DB::table('candidate_company_blocks')->where('user_id', $candidate->id)->where('company_id', $companyId)->delete();
    }

    /** @return Collection<int, int> */
    public function ids(User $candidate): Collection
    {
        return DB::table('candidate_company_blocks')->where('user_id', $candidate->id)->pluck('company_id')->map(fn ($id) => (int) $id);
    }

    /** Is any company of this staff member blocked by the candidate? */
    public static function blocksAnyCompanyOf(int $candidateId, User $staff): bool
    {
        return DB::table('candidate_company_blocks')
            ->where('user_id', $candidateId)
            ->whereIn('company_id', $staff->companies()->select('companies.id'))
            ->exists();
    }
}
