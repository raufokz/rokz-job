<?php

namespace App\Actions\Company;

use App\Enums\CompanyStatus;
use App\Enums\CompanyTrustTier;
use App\Models\Company;
use App\Models\User;
use App\Notifications\CompanyReviewed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/**
 * Every moderator decision about a company. Each one is authorised,
 * written to the activity log, and the owner is told by queued email.
 */
class VerifyCompany
{
    public function approve(Company $company, User $moderator): Company
    {
        $this->guard($company, $moderator, [CompanyStatus::PENDING, CompanyStatus::REJECTED, CompanyStatus::SUSPENDED]);

        return $this->decide($company, $moderator, CompanyStatus::APPROVED, null, 'approved');
    }

    public function reject(Company $company, User $moderator, string $note): Company
    {
        $this->guard($company, $moderator, [CompanyStatus::PENDING]);

        return $this->decide($company, $moderator, CompanyStatus::REJECTED, $this->requireNote($note), 'rejected');
    }

    public function suspend(Company $company, User $moderator, string $note): Company
    {
        $this->guard($company, $moderator, [CompanyStatus::APPROVED]);

        return $this->decide($company, $moderator, CompanyStatus::SUSPENDED, $this->requireNote($note), 'suspended');
    }

    /** Tier 1+ set by hand counts as manual verification; tier 0 removes it. */
    public function setTrustTier(Company $company, User $moderator, CompanyTrustTier $tier): Company
    {
        Gate::forUser($moderator)->authorize('moderate', $company);

        $from = $company->trust_tier;

        $company->forceFill([
            'trust_tier' => $tier,
            'is_verified' => $tier !== CompanyTrustTier::TIER_0,
            'verified_at' => $tier === CompanyTrustTier::TIER_0 ? null : ($company->verified_at ?? now()),
            'verification_method' => $tier === CompanyTrustTier::TIER_0 ? null : 'manual',
        ])->save();

        activity('companies')->performedOn($company)->causedBy($moderator)
            ->withProperties(['from' => $from->value, 'to' => $tier->value])
            ->log('trust tier changed');

        return $company;
    }

    /** @param  list<CompanyStatus>  $allowedFrom */
    private function guard(Company $company, User $moderator, array $allowedFrom): void
    {
        Gate::forUser($moderator)->authorize('moderate', $company);

        if (! in_array($company->status, $allowedFrom, true)) {
            throw new InvalidArgumentException("Company {$company->id} cannot move from {$company->status->value}.");
        }
    }

    private function requireNote(string $note): string
    {
        $note = trim($note);

        if (mb_strlen($note) < 10) {
            throw new InvalidArgumentException('A reason of at least 10 characters is required.');
        }

        return $note;
    }

    private function decide(Company $company, User $moderator, CompanyStatus $to, ?string $note, string $event): Company
    {
        return DB::transaction(function () use ($company, $moderator, $to, $note, $event) {
            $from = $company->status;
            $company->forceFill(['status' => $to])->save();

            activity('companies')->performedOn($company)->causedBy($moderator)
                ->withProperties(array_filter(['from' => $from->value, 'to' => $to->value, 'note' => $note]))
                ->log($event);

            // Queued; runs after the transaction commits.
            $company->owner?->notify((new CompanyReviewed($company, $to, $note))->afterCommit());

            return $company;
        });
    }
}
