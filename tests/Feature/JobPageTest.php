<?php

use App\Enums\ApplyMethod;
use App\Enums\CompanyStatus;
use App\Enums\JobStatus;
use App\Enums\RemoteType;
use App\Enums\SalaryPeriod;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobType;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** A live job from a verified company: only those carry JobPosting (spec §3.16). */
function publicJob(array $attributes = []): Job
{
    return Job::factory()->approved()->create(array_merge([
        'company_id' => fn () => Company::factory()->create(['is_verified' => true])->id,
        'title' => 'Laravel Developer',
        'description' => '<p>Build payment tools for small shops.</p>',
        'requirements' => '<ul><li>Three years of PHP</li></ul>',
        'expires_at' => now()->addDays(30),
    ], $attributes));
}

/** @return list<array<string, mixed>> */
function jsonLd(string $html): array
{
    preg_match_all('/<script type="application\/ld\+json">(.+?)<\/script>/s', $html, $m);

    return array_map(fn (string $json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $m[1]);
}

it('shows a live job with one h1, its sections and a canonical url', function () {
    $job = publicJob();

    $this->get('/jobs/'.$job->slug)
        ->assertOk()
        ->assertSee('<h1 class="text-2xl sm:text-3xl font-bold text-ink break-words">Laravel Developer</h1>', false)
        ->assertSee('Build payment tools for small shops.')
        ->assertSee('Three years of PHP')
        ->assertSee('<link rel="canonical" href="'.route('jobs.show', $job->slug).'">', false)
        ->assertSee('<meta name="robots" content="index, follow">', false);
});

it('describes a live job as a JobPosting Google can read', function () {
    $type = JobType::factory()->create(['slug' => 'full-time']);
    $job = publicJob([
        'job_type_id' => $type->id, 'remote_type' => RemoteType::REMOTE,
        'salary_min' => 150000, 'salary_max' => 200000, 'salary_period' => SalaryPeriod::MONTH,
    ]);

    $schemas = collect(jsonLd($this->get('/jobs/'.$job->slug)->getContent()))->keyBy('@type');
    $posting = $schemas['JobPosting'];

    expect($posting['title'])->toBe('Laravel Developer')
        ->and($posting['employmentType'])->toBe('FULL_TIME')
        ->and($posting['jobLocationType'])->toBe('TELECOMMUTE')
        ->and($posting['hiringOrganization']['name'])->toBe($job->company->name)
        ->and($posting['baseSalary']['value'])->toMatchArray(['minValue' => 150000, 'maxValue' => 200000, 'unitText' => 'MONTH'])
        ->and($posting['validThrough'])->toBe($job->expires_at->toIso8601String())
        ->and($posting['description'])->toContain('<li>Three years of PHP</li>')
        ->and($schemas['BreadcrumbList']['itemListElement'])->toHaveCount(3);
});

it('keeps an unverified company job indexable but out of Google for Jobs', function () {
    $job = publicJob(['company_id' => Company::factory()->create(['is_verified' => false])->id]);
    $response = $this->get('/jobs/'.$job->slug)->assertOk()
        ->assertSee('<meta name="robots" content="index, follow">', false);

    expect(collect(jsonLd($response->getContent()))->pluck('@type'))->not->toContain('JobPosting')->toContain('BreadcrumbList');
});

it('leaves hidden pay out of the schema and the page', function () {
    $job = publicJob(['salary_min' => 300000, 'salary_max' => 400000, 'hide_salary' => true]);
    $html = $this->get('/jobs/'.$job->slug)->assertOk()->getContent();

    $posting = collect(jsonLd($html))->firstWhere('@type', 'JobPosting');
    expect($posting)->toBeArray()->not->toHaveKey('baseSalary')
        ->and($html)->not->toContain('300,000');
});

it('keeps an ended job at 200 with a banner, no JobPosting and similar open jobs', function (JobStatus $status) {
    $job = publicJob(['status' => $status]);
    $similar = publicJob(['title' => 'Similar Open Role', 'job_category_id' => $job->job_category_id]);

    $response = $this->get('/jobs/'.$job->slug)
        ->assertOk()
        ->assertSee(__('This job is no longer open'))
        ->assertSee('Similar Open Role')
        ->assertDontSee(__('Applying on ROKZ opens soon'));

    expect(collect(jsonLd($response->getContent()))->pluck('@type')->all())->toBe(['BreadcrumbList']);
})->with([JobStatus::CLOSED, JobStatus::EXPIRED]);

it('treats an approved job past its expiry date as ended before the daily run', function () {
    $job = publicJob(['expires_at' => now()->subHour()]);

    $this->get('/jobs/'.$job->slug)->assertOk()->assertSee(__('This job is no longer open'));
});

it('keeps a paused job out of the index', function () {
    $job = publicJob(['status' => JobStatus::PAUSED]);

    $this->get('/jobs/'.$job->slug)
        ->assertOk()
        ->assertSee(__('This job is paused'))
        ->assertSee('<meta name="robots" content="noindex, follow">', false);
});

it('does not exist publicly before approval or for a company that is not approved', function (JobStatus $status) {
    $this->get('/jobs/'.publicJob(['status' => $status])->slug)->assertNotFound();
})->with([JobStatus::DRAFT, JobStatus::PENDING, JobStatus::CHANGES_REQUESTED, JobStatus::REJECTED]);

it('hides every job of a suspended company', function () {
    $company = Company::factory()->create(['status' => CompanyStatus::SUSPENDED]);

    $this->get('/jobs/'.publicJob(['company_id' => $company->id])->slug)->assertNotFound();
    $this->get('/jobs/no-such-job')->assertNotFound();
});

it('shows other companies jobs to a signed-in employer', function () {
    $job = publicJob();

    $this->actingAs(User::factory()->employer()->create())->get('/jobs/'.$job->slug)->assertOk();
});

it('links out for external and email applications, safely', function () {
    $external = publicJob(['apply_method' => ApplyMethod::EXTERNAL_URL, 'external_url' => 'https://careers.example.com/123']);
    $email = publicJob(['apply_method' => ApplyMethod::EMAIL, 'apply_email' => 'jobs@example.com']);
    $unsafe = publicJob(['apply_method' => ApplyMethod::EXTERNAL_URL, 'external_url' => 'javascript:alert(1)']);

    $this->get('/jobs/'.$external->slug)->assertSee('href="https://careers.example.com/123"', false)->assertSee('rel="nofollow noopener noreferrer"', false);
    $this->get('/jobs/'.$email->slug)->assertSee('href="mailto:jobs@example.com?subject=Laravel%20Developer"', false);
    $this->get('/jobs/'.$unsafe->slug)->assertOk()->assertDontSee('javascript:alert', false);
});

it('counts one view per visitor a day and skips bots and the company itself', function () {
    $job = publicJob();
    $browser = ['User-Agent' => 'Mozilla/5.0 (Linux; Android 14) Mobile Safari'];

    $this->get('/jobs/'.$job->slug, $browser)->assertOk();
    $this->get('/jobs/'.$job->slug, $browser)->assertOk();
    $this->get('/jobs/'.$job->slug, ['User-Agent' => 'Googlebot/2.1'])->assertOk();

    $owner = User::find($job->company->owner_id);
    $this->actingAs($owner)->get('/jobs/'.$job->slug, $browser)->assertOk();

    expect($job->fresh()->views_count)->toBe(1)
        ->and(DB::table('job_views')->where('job_id', $job->id)->count())->toBe(1)
        ->and(DB::table('job_views')->value('ip_hash'))->not->toContain('127.0.0.1');
});

it('runs a fixed number of queries however many similar jobs there are', function () {
    $job = publicJob();
    $count = function () use ($job): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/jobs/'.$job->slug, ['User-Agent' => 'Googlebot'])->assertOk();

        return count(DB::getQueryLog());
    };

    publicJob(['job_category_id' => $job->job_category_id]);
    $one = $count();
    foreach (range(1, 3) as $i) {
        publicJob(['job_category_id' => $job->job_category_id]);
    }

    expect($count())->toBe($one);
});
