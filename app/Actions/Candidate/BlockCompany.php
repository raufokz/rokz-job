<?php

namespace App\Actions\Candidate;

use App\Enums\CompanyStatus;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** A candidate's company block list: blocked companies never see their profile or CVs. */
class BlockCompany
{
    public const MAX = 50;

    /** Companies shown per search on the privacy step. */
    public const SEARCH_LIMIT = 5;

    public function block(User $candidate, Company $company): void
    {
        $this->ensureCandidate($candidate);

        if ($company->status !== CompanyStatus::APPROVED) {
            throw ValidationException::withMessages(['blockSearch' => __('That company cannot be found.')]);
        }

        if ($this->ids($candidate)->count() >= self::MAX) {
            throw ValidationException::withMessages(['blockSearch' => __('You can block up to :max companies.', ['max' => self::MAX])]);
        }

        DB::table('candidate_blocked_companies')->insertOrIgnore([
            'user_id' => $candidate->id,
            'company_id' => $company->id,
            'created_at' => now(),
        ]);
    }

    public function blockById(User $candidate, int $companyId): void
    {
        $company = Company::query()->find($companyId);
        if ($company === null) {
            throw ValidationException::withMessages(['blockSearch' => __('That company cannot be found.')]);
        }

        $this->block($candidate, $company);
    }

    public function unblock(User $candidate, int $companyId): void
    {
        $this->ensureCandidate($candidate);

        DB::table('candidate_blocked_companies')->where('user_id', $candidate->id)->where('company_id', $companyId)->delete();
    }

    /**
     * The candidate's blocked companies, by name.
     *
     * @return EloquentCollection<int, Company>
     */
    public function blocked(User $candidate): EloquentCollection
    {
        return Company::query()->whereIn('id', $this->ids($candidate))->orderBy('name')->get(['id', 'name', 'slug']);
    }

    /**
     * Approved companies matching a name, not already blocked.
     *
     * @return EloquentCollection<int, Company>
     */
    public function search(User $candidate, string $term): EloquentCollection
    {
        $term = trim($term);
        if (mb_strlen($term) < 2) {
            return new EloquentCollection;
        }

        return Company::query()->where('status', CompanyStatus::APPROVED)
            ->where('name', 'like', '%'.addcslashes($term, '%_\\').'%')
            ->whereNotIn('id', $this->ids($candidate))
            ->orderBy('name')->limit(self::SEARCH_LIMIT)
            ->get(['id', 'name', 'slug']);
    }

    /** @return Collection<int, int> */
    public function ids(User $candidate): Collection
    {
        return DB::table('candidate_blocked_companies')->where('user_id', $candidate->id)->pluck('company_id')->map(fn ($id) => (int) $id);
    }

    private function ensureCandidate(User $user): void
    {
        if (! $user->isCandidate()) {
            throw new AuthorizationException(__('Only candidates can block companies.'));
        }
    }

    /** Is any company of this staff member blocked by the candidate? */
    public static function blocksAnyCompanyOf(int $candidateId, User $staff): bool
    {
        return DB::table('candidate_blocked_companies')
            ->where('user_id', $candidateId)
            ->whereIn('company_id', $staff->companies()->select('companies.id'))
            ->exists();
    }
}
