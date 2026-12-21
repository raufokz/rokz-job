<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\JobCategory;
use App\Services\JobSearchService;
use App\Services\Search\JobFilters;
use App\Support\Seo;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(JobSearchService $search): View
    {
        $seo = (new Seo(
            title: 'ROKZ',
            description: __('Find jobs in Pakistan, apply in two taps and track every application. Free for candidates.'),
            canonical: route('home'),
        ))->withSchema([
            '@type' => 'WebSite',
            'name' => 'ROKZ',
            'url' => route('home'),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('jobs.index').'?q={search_term_string}'],
                'query-input' => 'required name=search_term_string',
            ],
        ])->withSchema([
            // No logo or social profiles yet: add them here once ROKZ has them.
            '@type' => 'Organization',
            'name' => 'ROKZ',
            'url' => route('home'),
        ]);

        return view('public.home', [
            'seo' => $seo,
            'latest' => collect($search->search(JobFilters::fromArray([]), perPage: 6)->items()),
            'categories' => JobCategory::query()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'slug']),
            'cities' => City::query()->orderBy('id')->limit(8)->get(['id', 'name', 'slug']),
        ]);
    }
}
