<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Job;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use App\Services\Search\JobFilters;
use App\Services\Search\SearchDriver;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * The only way public pages find jobs (CLAUDE.md rule 7). Live jobs only, every company.
 */
class JobSearchService
{
    public function __construct(private SearchDriver $driver) {}

    private const CARD_RELATIONS = ['company:id,name,slug,logo,is_verified,is_government', 'city:id,name,slug', 'jobType:id,name,slug'];

    /**
     * Live jobs in the same category, newest first.
     *
     * @return Collection<int, Job>
     */
    public function related(Job $job, int $limit = 4): Collection
    {
        return $this->query(new JobFilters)
            ->where('jobs.job_category_id', $job->job_category_id)
            ->whereKeyNot($job->id)
            ->with(self::CARD_RELATIONS)
            ->limit($limit)
            ->get();
    }

    /**
     * One company's live jobs, for its public page.
     *
     * @return LengthAwarePaginator<int, Job>
     */
    public function forCompany(Company $company, int $page = 1): LengthAwarePaginator
    {
        return $this->query(new JobFilters)
            ->where('jobs.company_id', $company->id)
            ->with(self::CARD_RELATIONS)
            ->paginate(config('rokz.search.per_page'), ['jobs.*'], 'page', $page)
            ->withPath(route('companies.show', $company->slug));
    }

    /** @return LengthAwarePaginator<int, Job> */
    public function search(JobFilters $filters, ?int $perPage = null, int $page = 1): LengthAwarePaginator
    {
        return $this->query($filters)
            ->with(self::CARD_RELATIONS)
            ->paginate($perPage ?? config('rokz.search.per_page'), ['jobs.*'], 'page', $page)
            ->withQueryString();
    }

    /**
     * Jobs that went live from $since up to, not including, $until, for a candidate's alert:
     * not from a company they blocked, not one they applied to, and not one of $except.
     * Back-to-back windows share no job and miss none.
     *
     * @param  list<int>  $except
     * @return Builder<Job>
     */
    public function newFor(User $candidate, JobFilters $filters, CarbonInterface $since, CarbonInterface $until, array $except = []): Builder
    {
        return $this->query($filters)
            ->where('jobs.published_at', '>=', $since)
            ->where('jobs.published_at', '<', $until)
            ->whereNotIn('jobs.company_id', DB::table('candidate_blocked_companies')->where('user_id', $candidate->id)->select('company_id'))
            ->whereNotIn('jobs.id', DB::table('applications')->where('user_id', $candidate->id)->select('job_id'))
            ->whereNotIn('jobs.id', $except)
            ->with(self::CARD_RELATIONS);
    }

    /**
     * How many live jobs each search finds, all in one query.
     *
     * @param  array<int, JobFilters>  $searches
     * @return array<int, int>
     */
    public function counts(array $searches): array
    {
        if ($searches === []) {
            return [];
        }

        $query = DB::query();
        foreach ($searches as $key => $filters) {
            $count = $this->query($filters)->toBase()
                ->cloneWithout(['columns', 'orders'])->cloneWithoutBindings(['select', 'order'])
                ->selectRaw('count(*)');
            $query->selectSub($count, 'search_'.$key);
        }
        $row = (array) $query->first();

        return array_map(fn (int $key) => (int) $row['search_'.$key], array_combine(array_keys($searches), array_keys($searches)));
    }

    /** @return Builder<Job> */
    public function query(JobFilters $filters): Builder
    {
        // Public: an employer browsing /jobs sees every company's jobs, not only their own.
        $query = Job::query()->withoutGlobalScope(CompanyScope::class)->live();

        if ($filters->q !== null) {
            $this->driver->matchKeyword($query, $filters->q);
        }

        $this->whereSlug($query, 'city', $filters->city);
        $this->whereSlug($query, 'category', $filters->category);
        $this->whereSlug($query, 'jobType', $filters->type);
        $this->whereSlug($query, 'experienceLevel', $filters->level);
        $this->whereSlug($query, 'educationLevel', $filters->education);

        if ($filters->mode !== null) {
            $query->where('jobs.remote_type', $filters->mode);
        }

        if ($filters->posted !== null) {
            $query->where('jobs.published_at', '>=', now()->subDays(JobFilters::POSTED[$filters->posted]));
        }

        if ($filters->verified) {
            $query->whereHas('company', fn (Builder $q) => $q->where('is_verified', true));
        }

        if ($filters->government) {
            $query->whereHas('company', fn (Builder $q) => $q->where('is_government', true));
        }

        if ($filters->withSalary || $filters->salaryMin !== null) {
            $query->where('jobs.hide_salary', false)
                ->where(fn (Builder $q) => $q->whereNotNull('jobs.salary_min')->orWhereNotNull('jobs.salary_max'));
        }

        if ($filters->salaryMin !== null) {
            $this->whereMonthlyPayAtLeast($query, $filters->salaryMin);
        }

        // After keyword relevance (when there is a keyword), verified companies come first,
        // then the newest jobs (product ruling, spec §3.16).
        return $query
            ->orderByDesc(DB::table('companies')->select('is_verified')->whereColumn('companies.id', 'jobs.company_id'))
            ->orderByDesc('jobs.published_at')->orderByDesc('jobs.id');
    }

    /** @param  Builder<Job>  $query */
    private function whereSlug(Builder $query, string $relation, ?string $slug): void
    {
        if ($slug !== null) {
            $query->whereHas($relation, fn (Builder $q) => $q->where('slug', $slug));
        }
    }

    /**
     * Top of the range, converted to a month. PKR only: other currencies are not compared.
     *
     * @param  Builder<Job>  $query
     */
    private function whereMonthlyPayAtLeast(Builder $query, int $amount): void
    {
        $hours = (int) config('rokz.search.hours_per_month');
        $days = (int) config('rokz.search.days_per_month');

        $query->where('jobs.salary_currency', 'PKR')->whereRaw(
            "COALESCE(jobs.salary_max, jobs.salary_min) * CASE jobs.salary_period
                WHEN 'hour' THEN {$hours} WHEN 'day' THEN {$days} WHEN 'year' THEN 1 / 12 ELSE 1 END >= ?",
            [$amount],
        );
    }
}
