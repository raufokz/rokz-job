<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\JobCategory;
use App\Services\JobSearchService;
use App\Services\LandingPageService;
use App\Services\Search\JobFilters;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __construct(private JobSearchService $search, private LandingPageService $landing) {}

    public function categories(): View
    {
        $categories = JobCategory::query()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']);
        $pages = $this->landing->indexableCategoryCities()->groupBy(fn (array $p) => $p['category']->id);

        return view('public.landing.categories', [
            'categories' => $categories,
            'pages' => $pages,
            'seo' => new Seo(
                title: __('Job categories'),
                description: __('Browse jobs in Pakistan by category: software, marketing, sales, finance and more.'),
                canonical: route('categories.index'),
            ),
        ]);
    }

    public function city(Request $request, string $city): View
    {
        $city = City::query()->where('slug', $city)->firstOrFail(['id', 'name', 'slug']);
        $filters = new JobFilters(city: $city->slug);

        $related = $this->landing->indexableCategoryCities()
            ->filter(fn (array $p) => $p['city']->id === $city->id)
            ->map(fn (array $p) => ['label' => __(':category jobs in :city', ['category' => $p['category']->name, 'city' => $city->name]), 'url' => $this->landing->categoryCityUrl($p['category'], $city)])
            ->values();

        return $this->page($request, $filters, __('Jobs in :city', ['city' => $city->name]),
            __('Open jobs in :city from approved employers. New jobs are added every day.', ['city' => $city->name]),
            route('landing.city', $city->slug), [], $related->all());
    }

    public function categoryCity(Request $request, string $category, string $city): View
    {
        $category = JobCategory::query()->where('slug', $category)->firstOrFail(['id', 'name', 'slug']);
        $city = City::query()->where('slug', $city)->firstOrFail(['id', 'name', 'slug']);
        $filters = new JobFilters(city: $city->slug, category: $category->slug);

        return $this->page($request, $filters, __(':category jobs in :city', ['category' => $category->name, 'city' => $city->name]),
            __('Open :category jobs in :city from approved employers.', ['category' => $category->name, 'city' => $city->name]),
            $this->landing->categoryCityUrl($category, $city),
            [['name' => __('Jobs in :city', ['city' => $city->name]), 'url' => route('landing.city', $city->slug)]],
            [['label' => __('All jobs in :city', ['city' => $city->name]), 'url' => route('landing.city', $city->slug)]]);
    }

    /**
     * @param  list<array{name: string, url: string}>  $crumbs  between "Jobs" and this page
     * @param  list<array{label: string, url: string}>  $related
     */
    private function page(Request $request, JobFilters $filters, string $heading, string $intro, string $url, array $crumbs, array $related): View
    {
        $jobs = $this->search->search($filters, page: max(1, (int) $request->query('page', 1)))->withPath($url);
        $page = $jobs->currentPage();

        $seo = new Seo(
            title: $heading.($page > 1 ? ' — '.__('Page :page', ['page' => $page]) : ''),
            description: $intro,
            canonical: $page > 1 ? $url.'?page='.$page : $url,
        );

        // Spec §13: thin pages stay out of the index until enough jobs are live.
        if ($jobs->total() < $this->landing->minJobs()) {
            $seo->noindex();
        }

        $trail = [['name' => __('Jobs'), 'url' => route('jobs.index')], ...$crumbs, ['name' => $heading, 'url' => $url]];
        $seo->withSchema([
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $c, int $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => $c['url']], $trail, array_keys($trail)),
        ]);

        return view('public.landing.listing', [
            'seo' => $seo,
            'heading' => $heading,
            'intro' => $intro,
            'jobs' => $jobs,
            'trail' => $trail,
            'refineUrl' => route('jobs.index', $filters->toQuery()),
            'related' => $related,
        ]);
    }
}
