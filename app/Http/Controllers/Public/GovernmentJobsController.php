<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Services\JobSearchService;
use App\Services\LandingPageService;
use App\Services\Search\JobFilters;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /government-jobs: live government jobs (spec §3.17), indexed only once enough are open. */
class GovernmentJobsController extends Controller
{
    private const TOP_DEPARTMENTS = 5;

    public function __invoke(Request $request, JobSearchService $search, LandingPageService $landing): View
    {
        $url = route('government-jobs');
        $filters = new JobFilters(government: true);
        $jobs = $search->search($filters, page: max(1, (int) $request->query('page', 1)))->withPath($url);
        $page = $jobs->currentPage();
        $total = $jobs->total();

        $departments = $total === 0 ? collect() : Company::query()
            ->where('is_government', true)
            ->whereHas('liveJobs')
            ->withCount(['liveJobs as live_jobs_count'])
            ->orderByDesc('live_jobs_count')->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $heading = __('Government jobs in Pakistan');
        $intro = $total === 0
            ? __('Federal and provincial government jobs, copied from official advertisements with a link to each one.')
            : trans_choice(':count open government job, copied from its official advertisement.|:count open government jobs, each copied from its official advertisement.', $total)
                .($departments->isNotEmpty() ? ' '.__('Hiring now: :departments.', ['departments' => $departments->take(self::TOP_DEPARTMENTS)->pluck('name')->join(', ')]) : '');

        $seo = new Seo(
            title: ($total === 0 ? $heading : trans_choice(':count government job in Pakistan|:count government jobs in Pakistan', $total))
                .($page > 1 ? ' — '.__('Page :page', ['page' => $page]) : ''),
            description: $intro,
            canonical: $page > 1 ? $url.'?page='.$page : $url,
        );

        // Same gate as the other landing pages (spec §13).
        if ($total < $landing->minJobs()) {
            $seo->noindex();
        }

        $trail = [['name' => __('Jobs'), 'url' => route('jobs.index')], ['name' => $heading, 'url' => $url]];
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
            'insights' => ['companies' => $departments->take(self::TOP_DEPARTMENTS), 'companyCount' => $departments->count(), 'pay' => null],
            'related' => [],
        ]);
    }
}
