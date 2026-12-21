<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Company;
use App\Models\JobCategory;
use App\Services\JobSearchService;
use App\Services\LandingPageService;
use App\Services\Search\JobFilters;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LandingController extends Controller
{
    /** Links per related group on a category in city page. */
    private const RELATED_LIMIT = 8;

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
        $city = City::query()->where('slug', $city)->firstOrFail(['id', 'name', 'slug', 'lat', 'lng']);
        $pairs = $this->landing->indexableCategoryCities();

        $related = [
            [
                'heading' => __('Jobs in :city by category', ['city' => $city->name]),
                'links' => $pairs->filter(fn (array $p) => $p['city']->id === $city->id)
                    ->sortBy(fn (array $p) => $p['category']->name)
                    ->map(fn (array $p) => ['label' => __(':category jobs in :city', ['category' => $p['category']->name, 'city' => $city->name]), 'url' => $this->landing->categoryCityUrl($p['category'], $city)])
                    ->values()->all(),
            ],
            [
                'heading' => __('Jobs near :city', ['city' => $city->name]),
                'links' => $this->landing->nearbyCities($city)
                    ->map(fn (City $c) => ['label' => __('Jobs in :city', ['city' => $c->name]), 'url' => $this->landing->cityUrl($c)])
                    ->all(),
            ],
        ];

        return $this->page($request, new JobFilters(city: $city->slug), $city, null, route('landing.city', $city->slug), [], $related);
    }

    public function categoryCity(Request $request, string $category, string $city): View
    {
        $category = JobCategory::query()->where('slug', $category)->firstOrFail(['id', 'name', 'slug']);
        $city = City::query()->where('slug', $city)->firstOrFail(['id', 'name', 'slug', 'lat', 'lng']);
        $pairs = $this->landing->indexableCategoryCities();

        $related = [
            [
                'heading' => __(':category jobs in other cities', ['category' => $category->name]),
                'links' => $pairs->filter(fn (array $p) => $p['category']->id === $category->id && $p['city']->id !== $city->id)
                    ->sortBy(fn (array $p) => $p['city']->name)->take(self::RELATED_LIMIT)
                    ->map(fn (array $p) => ['label' => __(':category jobs in :city', ['category' => $category->name, 'city' => $p['city']->name]), 'url' => $this->landing->categoryCityUrl($category, $p['city'])])
                    ->values()->all(),
            ],
            [
                'heading' => __('Other jobs in :city', ['city' => $city->name]),
                'links' => [
                    ['label' => __('All jobs in :city', ['city' => $city->name]), 'url' => route('landing.city', $city->slug)],
                    ...$pairs->filter(fn (array $p) => $p['city']->id === $city->id && $p['category']->id !== $category->id)
                        ->sortBy(fn (array $p) => $p['category']->name)->take(self::RELATED_LIMIT)
                        ->map(fn (array $p) => ['label' => __(':category jobs in :city', ['category' => $p['category']->name, 'city' => $city->name]), 'url' => $this->landing->categoryCityUrl($p['category'], $city)])
                        ->values()->all(),
                ],
            ],
        ];

        return $this->page($request, new JobFilters(city: $city->slug, category: $category->slug), $city, $category,
            $this->landing->categoryCityUrl($category, $city),
            [['name' => __('Jobs in :city', ['city' => $city->name]), 'url' => route('landing.city', $city->slug)]],
            $related);
    }

    /**
     * @param  list<array{name: string, url: string}>  $crumbs  between "Jobs" and this page
     * @param  list<array{heading: string, links: list<array{label: string, url: string}>}>  $related
     */
    private function page(Request $request, JobFilters $filters, City $city, ?JobCategory $category, string $url, array $crumbs, array $related): View
    {
        $jobs = $this->search->search($filters, page: max(1, (int) $request->query('page', 1)))->withPath($url);
        $page = $jobs->currentPage();
        $total = $jobs->total();
        $insights = $total > 0 ? $this->landing->insights($city, $category) : ['companies' => collect(), 'companyCount' => 0, 'pay' => null];

        $place = ['city' => $city->name, 'category' => $category?->name];
        $heading = $category ? __(':category jobs in :city', $place) : __('Jobs in :city', $place);
        $title = $total === 0 ? $heading : ($category
            ? trans_choice(':count :category job in :city|:count :category jobs in :city', $total, $place)
            : trans_choice(':count job in :city|:count jobs in :city', $total, $place));

        $intro = $this->intro($total, $place, $insights);

        $seo = new Seo(
            title: $title.($page > 1 ? ' — '.__('Page :page', ['page' => $page]) : ''),
            description: $intro,
            canonical: $page > 1 ? $url.'?page='.$page : $url,
        );

        // Spec §13: thin pages stay out of the index until enough jobs are live.
        if ($total < $this->landing->minJobs()) {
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
            'insights' => $insights,
            'related' => array_values(array_filter($related, fn (array $group) => $group['links'] !== [])),
        ]);
    }

    /**
     * One honest summary, built only from what is live: count, who is hiring, typical pay.
     *
     * @param  array{city: string, category: string|null}  $place
     * @param  array{companies: Collection<int, Company>, companyCount: int, pay: array{jobs: int, low: int, median: int, high: int}|null}  $insights
     */
    private function intro(int $total, array $place, array $insights): string
    {
        if ($total === 0) {
            return $place['category']
                ? __('Open :category jobs in :city from approved employers.', $place)
                : __('Open jobs in :city from approved employers. New jobs are added every day.', $place);
        }

        $parts = [$place['category']
            ? trans_choice(':count open :category job in :city from approved employers.|:count open :category jobs in :city from approved employers.', $total, $place)
            : trans_choice(':count open job in :city from approved employers.|:count open jobs in :city from approved employers.', $total, $place)];

        if ($insights['companies']->isNotEmpty()) {
            $parts[] = __('Hiring now: :companies.', ['companies' => $insights['companies']->pluck('name')->join(', ')]);
        }

        if ($insights['pay'] !== null) {
            $parts[] = __('Typical advertised pay: PKR :low – :high a month.', ['low' => number_format($insights['pay']['low']), 'high' => number_format($insights['pay']['high'])]);
        }

        return implode(' ', $parts);
    }
}
