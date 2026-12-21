<?php

namespace App\Services;

use App\Models\Job;
use App\Models\JobCategory;
use App\Models\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Spec §11 /salary-guide. Pay worked out from live ROKZ jobs that show a PKR salary.
 * Not a market survey (spec: "not a salary-data company"): a figure appears only once
 * enough jobs back it, and every page that shows one says where it comes from.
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
        $pay = $this->monthlyPay()->selectRaw('jobs.job_category_id')
            ->toBase()->get()
            ->groupBy('job_category_id')
            ->filter(fn (Collection $group) => $group->count() >= $this->minJobs());

        $categories = JobCategory::query()->whereKey($pay->keys())->get(['id', 'name', 'slug'])->keyBy('id');

        return $pay
            ->filter(fn (Collection $group, int|string $id) => $categories->has($id))
            ->map(fn (Collection $group, int|string $id) => ['category' => $categories[$id], ...$this->summarise($group)])
            ->sortByDesc('median')
            ->values();
    }

    /**
     * The same figures for one city, optionally one category in it. Null below the gate.
     *
     * @return array{jobs: int, low: int, median: int, high: int}|null
     */
    public function forPlace(int $cityId, ?int $categoryId = null): ?array
    {
        $group = $this->monthlyPay()
            ->where('jobs.city_id', $cityId)
            ->when($categoryId !== null, fn (Builder $q) => $q->where('jobs.job_category_id', $categoryId))
            ->toBase()->get();

        return $group->count() >= $this->minJobs() ? $this->summarise($group) : null;
    }

    /**
     * Live jobs showing a PKR salary, each with one monthly figure: the middle of its range,
     * converted the same way search converts it.
     *
     * @return Builder<Job>
     */
    private function monthlyPay(): Builder
    {
        $hours = (int) config('rokz.search.hours_per_month');
        $days = (int) config('rokz.search.days_per_month');

        return Job::query()->withoutGlobalScope(CompanyScope::class)->live()->reorder()
            ->where('jobs.salary_currency', 'PKR')
            ->where('jobs.hide_salary', false)
            ->whereNotNull('jobs.salary_min')
            ->where('jobs.salary_min', '>', 0)
            ->selectRaw(
                "(jobs.salary_min + GREATEST(COALESCE(jobs.salary_max, jobs.salary_min), jobs.salary_min)) / 2
                    * CASE jobs.salary_period WHEN 'hour' THEN {$hours} WHEN 'day' THEN {$days} WHEN 'year' THEN 1 / 12 ELSE 1 END AS monthly"
            );
    }

    /**
     * @param  Collection<int, \stdClass>  $group  rows with a "monthly" column
     * @return array{jobs: int, low: int, median: int, high: int}
     */
    private function summarise(Collection $group): array
    {
        $values = $group->pluck('monthly')->map(fn ($v) => (float) $v)->sort()->values()->all();

        return [
            'jobs' => count($values),
            'low' => $this->rounded($this->percentile($values, 0.25)),
            'median' => $this->rounded($this->percentile($values, 0.5)),
            'high' => $this->rounded($this->percentile($values, 0.75)),
        ];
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
