<?php

namespace App\Services;

use App\Models\City;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\Scopes\CompanyScope;
use App\Services\Search\JobFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Programmatic SEO pages: /locations/{city} and /{category}-jobs-in-{city}.
 * Spec §13: only pages with enough live jobs are indexed and listed in the sitemap.
 */
class LandingPageService
{
    public function minJobs(): int
    {
        return (int) config('rokz.seo.landing_min_jobs');
    }

    public function cityUrl(City $city): string
    {
        return route('landing.city', $city->slug);
    }

    public function categoryCityUrl(JobCategory $category, City $city): string
    {
        return route('landing.category-city', ['category' => $category->slug, 'city' => $city->slug]);
    }

    /**
     * The landing URL equivalent to these filters, if there is one.
     */
    public function urlFor(JobFilters $filters): ?string
    {
        $query = $filters->toQuery();
        ksort($query);

        return match (array_keys($query)) {
            ['city'] => route('landing.city', $filters->city),
            ['category', 'city'] => route('landing.category-city', ['category' => $filters->category, 'city' => $filters->city]),
            default => null,
        };
    }

    /**
     * Live job counts per city that pass the gate.
     *
     * @return Collection<int, City>
     */
    public function indexableCities(): Collection
    {
        $counts = $this->liveJobs()->selectRaw('jobs.city_id, COUNT(*) as live')->whereNotNull('jobs.city_id')
            ->groupBy('jobs.city_id')->havingRaw('COUNT(*) >= ?', [$this->minJobs()])->pluck('live', 'city_id');

        return City::query()->whereKey($counts->keys())->orderBy('name')->get(['id', 'name', 'slug']);
    }

    /**
     * Category + city pairs that pass the gate.
     *
     * @return Collection<int, array{category: JobCategory, city: City}>
     */
    public function indexableCategoryCities(): Collection
    {
        $pairs = $this->liveJobs()->selectRaw('jobs.job_category_id, jobs.city_id')->whereNotNull('jobs.city_id')
            ->groupBy('jobs.job_category_id', 'jobs.city_id')->havingRaw('COUNT(*) >= ?', [$this->minJobs()])->toBase()->get();

        $categories = JobCategory::query()->whereKey($pairs->pluck('job_category_id')->unique())->get(['id', 'name', 'slug'])->keyBy('id');
        $cities = City::query()->whereKey($pairs->pluck('city_id')->unique())->get(['id', 'name', 'slug'])->keyBy('id');

        return $pairs
            ->filter(fn ($p) => $categories->has($p->job_category_id) && $cities->has($p->city_id))
            ->map(fn ($p) => ['category' => $categories[$p->job_category_id], 'city' => $cities[$p->city_id]])
            ->values();
    }

    /** @return Builder<Job> */
    private function liveJobs(): Builder
    {
        return Job::query()->withoutGlobalScope(CompanyScope::class)->live()->reorder();
    }
}
