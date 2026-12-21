<?php

namespace App\Actions\Company;

use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\Job;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * How many jobs a company may have open at once. rokz.jobs.free_open_jobs are free;
 * each job beyond that spends one of the company's job credits, which only a moderator
 * grants (payment comes in Phase 3, spec §20). Pending, changes-requested, live and
 * paused jobs hold a slot; closing or expiring a job frees it, but spent credits stay spent.
 */
class JobAllowance
{
    public const MAX_GRANT = 500;

    public static function free(): int
    {
        return (int) config('rokz.jobs.free_open_jobs');
    }

    public function openCount(Company $company, ?int $exceptJobId = null): int
    {
        return Job::query()->withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $company->id)
            ->whereIn('status', JobStatus::slotHolders())
            ->when($exceptJobId !== null, fn ($q) => $q->whereKeyNot($exceptJobId))
            ->count();
    }

    /** Free slots left right now (never below zero). */
    public function freeLeft(Company $company): int
    {
        return max(0, self::free() - $this->openCount($company));
    }

    /**
     * Called inside PublishJob's transaction before $job takes a slot. A job that already
     * holds one (resubmitted after changes) costs nothing. Otherwise a free slot is used,
     * or else one credit; with neither, the submit is refused.
     */
    public function claim(Job $job): void
    {
        if ($job->status->holdsSlot()) {
            return;
        }

        // Lock the company row so two submits at once cannot both take the last slot.
        $company = Company::query()->whereKey($job->company_id)->lockForUpdate()->firstOrFail();

        if ($this->openCount($company, $job->id) < self::free()) {
            return;
        }

        if ($company->job_credits < 1) {
            throw ValidationException::withMessages(['job' => trans_choice(
                '{1} Your company already has :count open job, the free limit. Close a job, or contact us to add more.|[2,*] Your company already has :count open jobs, the free limit. Close a job, or contact us to add more.',
                self::free(),
            )]);
        }

        $company->forceFill(['job_credits' => $company->job_credits - 1])->save();

        activity('companies')->performedOn($company)
            ->withProperties(['job_id' => $job->id, 'credits_left' => $company->job_credits])
            ->log('job credit spent');
    }

    /** A moderator adds credits (or removes them with a negative number). */
    public function grant(Company $company, User $moderator, int $credits, string $note): Company
    {
        Gate::forUser($moderator)->authorize('moderate', $company);

        $note = trim($note);
        if ($credits === 0 || abs($credits) > self::MAX_GRANT || mb_strlen($note) < 3) {
            throw new InvalidArgumentException('A non-zero amount up to '.self::MAX_GRANT.' and a note are required.');
        }

        return DB::transaction(function () use ($company, $moderator, $credits, $note) {
            $locked = Company::query()->whereKey($company->id)->lockForUpdate()->firstOrFail();
            $from = $locked->job_credits;
            $locked->forceFill(['job_credits' => max(0, $from + $credits)])->save();

            activity('companies')->performedOn($locked)->causedBy($moderator)
                ->withProperties(['from' => $from, 'to' => $locked->job_credits, 'note' => $note])
                ->log('job credits changed');

            return $company->setRawAttributes($locked->getAttributes(), true);
        });
    }
}
