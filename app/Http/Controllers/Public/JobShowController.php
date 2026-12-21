<?php

namespace App\Http\Controllers\Public;

use App\Actions\Job\RecordJobView;
use App\Enums\CompanyStatus;
use App\Enums\JobStatus;
use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\Scopes\CompanyScope;
use App\Services\JobSearchService;
use App\Support\JobPostingSchema;
use App\Support\Seo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JobShowController extends Controller
{
    public function __invoke(Request $request, string $slug, JobSearchService $search, RecordJobView $views): View
    {
        $job = Job::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->with(['company', 'category', 'jobType', 'experienceLevel', 'educationLevel', 'city.country', 'country'])
            ->where('slug', $slug)
            ->firstOrFail();

        // Unpublished jobs and jobs of companies that are not approved do not exist publicly.
        abort_unless($job->company?->status === CompanyStatus::APPROVED, 404);

        $state = match (true) {
            $job->isLive() => 'live',
            $job->status === JobStatus::PAUSED => 'paused',
            in_array($job->status, [JobStatus::APPROVED, JobStatus::CLOSED, JobStatus::EXPIRED], true) => 'ended',
            default => abort(404),
        };

        $seo = $this->seo($job, $state);

        if ($state === 'live') {
            defer(fn () => $views->handle($job, $request->user(), $request->ip(), $request->userAgent(), $request->headers->get('referer')));
        }

        return view('public.jobs.show', [
            'seo' => $seo,
            'job' => $job,
            'state' => $state,
            'related' => $search->related($job),
        ]);
    }

    private function seo(Job $job, string $state): Seo
    {
        $title = __(':title at :company', ['title' => $job->title, 'company' => $job->company?->name]);
        $where = $job->locationLabel();

        $seo = new Seo(
            title: $where !== '' ? $title.' — '.$where : $title,
            description: (string) $job->description,
            canonical: route('jobs.show', $job->slug),
            image: $job->company?->logoUrl(),
        );

        $crumbs = [['name' => __('Jobs'), 'url' => route('jobs.index')]];
        if ($job->category !== null) {
            $crumbs[] = ['name' => $job->category->name, 'url' => route('jobs.index', ['category' => $job->category->slug])];
        }
        $crumbs[] = ['name' => $job->title, 'url' => route('jobs.show', $job->slug)];

        $seo->withSchema([
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $c, int $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => $c['url'],
            ], $crumbs, array_keys($crumbs)),
        ]);

        // Spec §13: an ended job stays at 200 without JobPosting; a paused one is kept out of the index.
        // Spec §3.16: only verified companies are sent to Google for Jobs; the page itself stays indexable.
        return match ($state) {
            'live' => $job->company?->is_verified ? $seo->withSchema(JobPostingSchema::for($job)) : $seo,
            'paused' => $seo->noindex(),
            default => $seo,
        };
    }
}
