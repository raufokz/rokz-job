<?php

use App\Models\City;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobCategory;
use App\Services\LandingPageService;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->lahore = City::factory()->create(['name' => 'Lahore', 'slug' => 'lahore']);
    $this->software = JobCategory::factory()->create(['name' => 'Software', 'slug' => 'software-technology', 'parent_id' => null]);
});

function liveIn(City $city, ?JobCategory $category = null, int $count = 1, array $extra = []): void
{
    foreach (range(1, $count) as $i) {
        Job::factory()->approved()->create(array_merge([
            'city_id' => $city->id,
            'expires_at' => now()->addWeek(),
        ], $category ? ['job_category_id' => $category->id] : [], $extra));
    }
}

it('indexes a city page once three jobs are live there, not before', function () {
    liveIn($this->lahore, count: 2);

    $this->get('/locations/lahore')
        ->assertOk()
        ->assertSee('Jobs in Lahore')
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    liveIn($this->lahore);

    $this->get('/locations/lahore')
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<link rel="canonical" href="'.route('landing.city', 'lahore').'">', false);
});

it('serves the category in city page from its programmatic URL', function () {
    liveIn($this->lahore, $this->software, 3, ['title' => 'Laravel Developer']);
    liveIn($this->lahore, count: 1, extra: ['title' => 'Accountant Role']);

    $this->get('/software-technology-jobs-in-lahore')
        ->assertOk()
        ->assertSee('Software jobs in Lahore')
        ->assertSee('Laravel Developer')
        ->assertDontSee('Accountant Role')
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee(route('jobs.index', ['city' => 'lahore', 'category' => 'software-technology']));
});

it('404s for unknown cities and categories', function () {
    $this->get('/locations/atlantis')->assertNotFound();
    $this->get('/software-technology-jobs-in-atlantis')->assertNotFound();
    $this->get('/nothing-jobs-in-lahore')->assertNotFound();
});

it('has an empty state and stays out of the index with nothing live', function () {
    $this->get('/locations/lahore')
        ->assertOk()
        ->assertSee(__('No open jobs here right now'))
        ->assertSee('noindex, follow', false);
});

it('lists only the pairs that pass the gate, and links them from the city and category pages', function () {
    liveIn($this->lahore, $this->software, 3);
    $marketing = JobCategory::factory()->create(['name' => 'Marketing', 'slug' => 'marketing']);
    liveIn($this->lahore, $marketing, 2);

    $pairs = app(LandingPageService::class)->indexableCategoryCities();
    expect($pairs)->toHaveCount(1)
        ->and($pairs->first()['category']->slug)->toBe('software-technology');

    $this->get('/locations/lahore')->assertSee(route('landing.category-city', ['category' => 'software-technology', 'city' => 'lahore']), false)
        ->assertDontSee('/marketing-jobs-in-lahore', false);
    $this->get('/categories')->assertOk()->assertSee('/software-technology-jobs-in-lahore', false)->assertSee('Marketing');
});

it('points a city-only /jobs search at the city page', function () {
    $this->get('/jobs?city=lahore')
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route('landing.city', 'lahore').'">', false)
        ->assertDontSee('noindex', false);

    $this->get('/jobs?city=lahore&mode=remote')->assertSee('noindex, follow', false);
});

it('counts the gate on live jobs only', function () {
    liveIn($this->lahore, count: 3, extra: ['expires_at' => now()->subDay()]);

    expect(app(LandingPageService::class)->indexableCities())->toBeEmpty();
});

it('runs a fixed number of queries for a landing page', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/locations/lahore')->assertOk();

        return count(DB::getQueryLog());
    };

    liveIn($this->lahore, $this->software, 2);
    $few = $count();
    foreach (range(1, 8) as $i) {
        liveIn($this->lahore, JobCategory::factory()->create(), 1, ['company_id' => Company::factory()->create()->id]);
    }

    expect($count())->toBe($few);
});
