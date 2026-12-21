<?php

use App\Enums\JobStatus;
use App\Models\Job;

it('shows the newest live jobs and nothing unpublished', function () {
    $live = Job::factory()->approved()->create(['title' => 'Live Laravel Role', 'expires_at' => now()->addMonth()]);
    Job::factory()->create(['title' => 'Pending Secret Role', 'status' => JobStatus::PENDING]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Find your next job in Pakistan')
        ->assertSee($live->title)
        ->assertSee(route('jobs.show', $live->slug), false)
        ->assertDontSee('Pending Secret Role');
});

it('has an empty state with one call to action when no job is live', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(__('No jobs are live yet'))
        ->assertSee(route('register.employer'), false);
});

it('is indexable, canonical and describes the site search', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('<meta name="robots" content="index, follow">')
        ->toContain('<link rel="canonical" href="'.route('home').'">');

    preg_match('/<script type="application\/ld\+json">(.+?)<\/script>/s', $html, $m);
    $schema = json_decode($m[1], true, flags: JSON_THROW_ON_ERROR);

    expect($schema['@type'])->toBe('WebSite')
        ->and($schema['potentialAction']['target']['urlTemplate'])->toContain('/jobs?q={search_term_string}');
});

it('searches with a plain GET form that works without JavaScript', function () {
    $this->get('/')
        ->assertSee('action="'.route('jobs.index').'"', false)
        ->assertSee('name="q"', false)
        ->assertSee('name="city"', false);
});

it('keeps every crawler out outside production', function () {
    $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false);
});

it('blocks only the private areas in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /candidate')
        ->assertSee('Disallow: /admin')
        ->assertDontSee("Disallow: /\n", false);
});

it('describes ROKZ as an organization for search engines', function () {
    $this->get('/')->assertSee('"@type":"Organization","name":"ROKZ"', false);
});
