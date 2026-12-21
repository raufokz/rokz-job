<?php

namespace App\Services;

use App\Models\City;
use App\Models\Company;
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
    /** Companies named on a landing page, and nearby cities linked from it. */
    public const TOP_COMPANIES = 3;

    public const NEARBY_CITIES = 5;

    public function __construct(private SalaryGuideService $salaries) {}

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

        return City::query()->whereKey($counts->keys())->orderBy('name')->get(['id', 'name', 'slug', 'lat', 'lng']);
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

    /**
     * Real figures for a landing page: who is hiring there and, once enough jobs show it, typical pay.
     *
     * @return array{companies: Collection<int, Company>, companyCount: int, pay: array{jobs: int, low: int, median: int, high: int}|null}
     */
    public function insights(City $city, ?JobCategory $category = null): array
    {
        $perCompany = $this->liveJobs()->selectRaw('jobs.company_id, COUNT(*) as live')
            ->where('jobs.city_id', $city->id)
            ->when($category !== null, fn (Builder $q) => $q->where('jobs.job_category_id', $category?->id))
            ->groupBy('jobs.company_id')->orderByDesc('live')->orderBy('jobs.company_id')
            ->pluck('live', 'company_id');

        $top = $perCompany->keys()->take(self::TOP_COMPANIES);
        $companies = Company::query()->whereKey($top)->get(['id', 'name', 'slug'])
            ->sortBy(fn (Company $c) => $top->search($c->id))->values();

        return [
            'companies' => $companies,
            'companyCount' => $perCompany->count(),
            'pay' => $this->salaries->forPlace($city->id, $category?->id),
        ];
    }

    /**
     * Indexable cities nearest to this one, by straight-line distance.
     *
     * @return Collection<int, City>
     */
    public function nearbyCities(City $city): Collection
    {
        if ($city->lat === null || $city->lng === null) {
            return collect();
        }

        return $this->indexableCities()
            ->filter(fn (City $other) => $other->id !== $city->id && $other->lat !== null && $other->lng !== null)
            ->sortBy(fn (City $other) => $this->distanceKm((float) $city->lat, (float) $city->lng, (float) $other->lat, (float) $other->lng))
            ->take(self::NEARBY_CITIES)
            ->values();
    }

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    /** @return Builder<Job> */
    private function liveJobs(): Builder
    {
        return Job::query()->withoutGlobalScope(CompanyScope::class)->live()->reorder();
    }

    /** Live government jobs: /government-jobs is indexed (and in the sitemap) from minJobs() up. */
    public function governmentJobCount(): int
    {
        return $this->liveJobs()->whereHas('company', fn (Builder $q) => $q->where('is_government', true))->count();
    }
}
