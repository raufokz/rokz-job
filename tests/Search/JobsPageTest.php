<?php

use App\Livewire\Public\JobsIndex;
use App\Models\City;
use App\Models\Job;
use App\Support\SearchRateLimit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

function openJob(array $attributes = []): Job
{
    return Job::factory()->approved()->create(array_merge(['expires_at' => now()->addMonth()], $attributes));
}

beforeEach(fn () => RateLimiter::clear(md5('search'.SearchRateLimit::limiterKey('127.0.0.1'))));

it('renders live jobs in the server HTML, indexable when unfiltered', function () {
    $job = openJob(['title' => 'Laravel Developer']);

    $this->get('/jobs')
        ->assertOk()
        ->assertSee('<h1', false)
        ->assertSee('Laravel Developer')
        ->assertSee(route('jobs.show', $job->slug), false)
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<link rel="canonical" href="'.route('jobs.index').'">', false);
});

it('applies filters from the URL and keeps filtered pages out of the index', function () {
    $lahore = City::factory()->create(['name' => 'Lahore', 'slug' => 'lahore']);
    openJob(['title' => 'Laravel Developer', 'city_id' => $lahore->id]);
    openJob(['title' => 'Laravel Lead Karachi']);

    $this->get('/jobs?city=lahore&q=laravel')
        ->assertOk()
        ->assertSee('Jobs in Lahore')
        ->assertSee('Laravel Developer')
        ->assertDontSee('Laravel Lead Karachi')
        ->assertSee('<meta name="robots" content="noindex, follow">', false);
});

it('ignores tampered parameters instead of failing', function () {
    openJob(['title' => 'Still Shown']);

    $this->get('/jobs?city=<script>&salary_min=-1&mode=moon&posted=forever&q[]=x')
        ->assertOk()
        ->assertSee('Still Shown')
        ->assertDontSee('<script>', false);
});

it('updates results when a filter changes and removes it from a chip', function () {
    $lahore = City::factory()->create(['name' => 'Lahore', 'slug' => 'lahore']);
    openJob(['title' => 'Lahore Role', 'city_id' => $lahore->id]);
    openJob(['title' => 'Elsewhere Role']);

    Livewire::withQueryParams([])->test(JobsIndex::class)
        ->set('city', 'lahore')
        ->assertSee('Lahore Role')
        ->assertDontSee('Elsewhere Role')
        ->assertSee(__('Remove filter: :filter', ['filter' => 'Lahore']))
        ->call('remove', 'city')
        ->assertSee('Elsewhere Role')
        ->assertSet('city', '');
});

it('applies the keyword on submit, not on every keystroke', function () {
    openJob(['title' => 'Laravel Developer']);
    openJob(['title' => 'Accountant']);

    Livewire::test(JobsIndex::class)
        ->set('keyword', 'laravel')
        ->assertSee('Accountant')
        ->call('search')
        ->assertSet('q', 'laravel')
        ->assertDontSee('Accountant');
});

it('offers to clear filters when nothing matches, and posting when nothing is live', function () {
    openJob(['title' => 'Only Job']);

    Livewire::test(JobsIndex::class)
        ->set('mode', 'remote')
        ->set('verified', true)
        ->assertSee(__('No jobs match these filters'))
        ->call('clearAll')
        ->assertSee('Only Job')
        ->assertSet('verified', false);

    Job::query()->withoutGlobalScopes()->delete();

    $this->get('/jobs')->assertSee(__('No jobs are live yet'));
});

it('pages with real links that keep the filters', function () {
    foreach (range(1, 21) as $i) {
        openJob(['remote_type' => 'remote']);
    }

    $this->get('/jobs?mode=remote')
        ->assertOk()
        ->assertSee('href="'.e(route('jobs.index', ['mode' => 'remote', 'page' => 2])).'"', false);

    $this->get('/jobs?page=2')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route('jobs.index', ['page' => 2]).'">', false);
});

it('limits search to 60 a minute per IP across page loads and filter changes', function () {
    foreach (range(1, 59) as $i) {
        $this->get('/jobs')->assertOk();
    }

    // The 60th request is a Livewire filter change: still allowed, then the budget is gone.
    Livewire::test(JobsIndex::class)->set('mode', 'remote')->assertSet('throttled', false)
        ->set('mode', 'hybrid')->assertSet('throttled', true)->assertSee(__('Too many searches'));

    $this->get('/jobs')->assertTooManyRequests();
});

it('runs the same number of queries for 3 jobs as for 20', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/jobs')->assertOk();

        return count(DB::getQueryLog());
    };

    foreach (range(1, 3) as $i) {
        openJob();
    }
    $few = $count();

    foreach (range(1, 17) as $i) {
        openJob();
    }

    expect($count())->toBe($few);
});
