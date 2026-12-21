<?php

namespace App\Services;

use App\Models\Job;
use App\Models\JobCategory;
use App\Models\Scopes\CompanyScope;
use Illuminate\Support\Collection;

/**
 * Spec §11 /salary-guide. Pay per category, worked out from live ROKZ jobs that show
 * a PKR salary. Not a market survey (spec: "not a salary-data company"): a category
 * appears only once enough jobs back it, and the page says where the numbers come from.
 */
class SalaryGuideService
{
    public function minJobs(): int
    {
        return (int) config('rokz.seo.salary_guide_min_jobs');
    }

    /**
     * Monthly PKR per category (25th percentile, median, 75th percentile), highest median first.
     *
     * @return Collection<int, array{category: JobCategory, jobs: int, low: int, median: int, high: int}>
     */
    public function rows(): Collection
    {
        $hours = (int) config('rokz.search.hours_per_month');
        $days = (int) config('rokz.search.days_per_month');

        // One monthly figure per job: the middle of its range, converted the same way search converts it.
        $pay = Job::query()->withoutGlobalScope(CompanyScope::class)->live()->reorder()
            ->where('jobs.salary_currency', 'PKR')
            ->where('jobs.hide_salary', false)
            ->whereNotNull('jobs.salary_min')
            ->where('jobs.salary_min', '>', 0)
            ->selectRaw(
                "jobs.job_category_id, (jobs.salary_min + GREATEST(COALESCE(jobs.salary_max, jobs.salary_min), jobs.salary_min)) / 2
                    * CASE jobs.salary_period WHEN 'hour' THEN {$hours} WHEN 'day' THEN {$days} WHEN 'year' THEN 1 / 12 ELSE 1 END AS monthly"
            )
            ->toBase()->get()
            ->groupBy('job_category_id')
            ->filter(fn (Collection $group) => $group->count() >= $this->minJobs());

        $categories = JobCategory::query()->whereKey($pay->keys())->get(['id', 'name', 'slug'])->keyBy('id');

        return $pay
            ->filter(fn (Collection $group, int|string $id) => $categories->has($id))
            ->map(function (Collection $group, int|string $id) use ($categories) {
                $values = $group->pluck('monthly')->map(fn ($v) => (float) $v)->sort()->values()->all();

                return [
                    'category' => $categories[$id],
                    'jobs' => count($values),
                    'low' => $this->rounded($this->percentile($values, 0.25)),
                    'median' => $this->rounded($this->percentile($values, 0.5)),
                    'high' => $this->rounded($this->percentile($values, 0.75)),
                ];
            })
            ->sortByDesc('median')
            ->values();
    }

    /** @param  list<float>  $sorted */
    private function percentile(array $sorted, float $p): float
    {
        $pos = (count($sorted) - 1) * $p;
        $lower = (int) floor($pos);
        $upper = (int) ceil($pos);

        return $sorted[$lower] + ($sorted[$upper] - $sorted[$lower]) * ($pos - $lower);
    }

    /** To the nearest thousand: the data is not precise enough for more. */
    private function rounded(float $amount): int
    {
        return (int) (round($amount / 1000) * 1000);
    }
}
