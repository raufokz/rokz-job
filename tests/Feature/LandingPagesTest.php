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

it('titles and describes a landing page from live data: count, who is hiring, typical pay', function () {
    $acme = Company::factory()->create(['name' => 'Acme Systems']);
    $beta = Company::factory()->create(['name' => 'Beta Labs']);
    liveIn($this->lahore, $this->software, 3, ['company_id' => $acme->id]);
    liveIn($this->lahore, $this->software, 1, ['company_id' => $beta->id]);

    $this->get('/software-technology-jobs-in-lahore')
        ->assertOk()
        ->assertSee('<title>4 Software jobs in Lahore — ROKZ</title>', false)
        ->assertSee('4 open Software jobs in Lahore from approved employers. Hiring now: Acme Systems, Beta Labs.')
        ->assertSee(route('companies.show', $acme->slug), false)
        ->assertDontSee(__('Typical pay a month'));

    // Five jobs showing a PKR monthly salary unlock the pay figure.
    liveIn($this->lahore, $this->software, 5, ['company_id' => $acme->id, 'salary_min' => 100000, 'salary_max' => null, 'salary_currency' => 'PKR', 'salary_period' => 'month', 'hide_salary' => false]);

    $this->get('/software-technology-jobs-in-lahore')
        ->assertSee('<title>9 Software jobs in Lahore — ROKZ</title>', false)
        ->assertSee(__('Typical pay a month'))
        ->assertSee('PKR 100,000')
        ->assertSee(route('salary-guide'), false);
});

it('keeps the plain title and no figures when nothing is live', function () {
    $this->get('/locations/lahore')
        ->assertSee('<title>Jobs in Lahore — ROKZ</title>', false)
        ->assertDontSee(__('Companies hiring'));
});

it('links a city to the nearest indexable cities, nearest first', function () {
    $this->lahore->update(['lat' => 31.5204, 'lng' => 74.3587]);
    $islamabad = City::factory()->create(['name' => 'Islamabad', 'slug' => 'islamabad', 'lat' => 33.6844, 'lng' => 73.0479]);
    $karachi = City::factory()->create(['name' => 'Karachi', 'slug' => 'karachi', 'lat' => 24.8607, 'lng' => 67.0011]);
    $multan = City::factory()->create(['name' => 'Multan', 'slug' => 'multan', 'lat' => 30.1575, 'lng' => 71.5249]);
    liveIn($islamabad, count: 3);
    liveIn($karachi, count: 3);
    liveIn($multan, count: 2); // below the gate: never linked

    $html = $this->get('/locations/lahore')->assertSee(__('Jobs near :city', ['city' => 'Lahore']))->getContent();

    expect($html)->not->toContain(route('landing.city', 'multan'))
        ->and(strpos($html, route('landing.city', 'islamabad')))->toBeLessThan(strpos($html, route('landing.city', 'karachi')));
});

it('links a category in city page to the same category elsewhere and other categories here, gated', function () {
    $karachi = City::factory()->create(['name' => 'Karachi', 'slug' => 'karachi']);
    $quetta = City::factory()->create(['name' => 'Quetta', 'slug' => 'quetta']);
    $marketing = JobCategory::factory()->create(['name' => 'Marketing', 'slug' => 'marketing']);
    $sales = JobCategory::factory()->create(['name' => 'Sales', 'slug' => 'sales']);
    liveIn($this->lahore, $this->software, 3);
    liveIn($karachi, $this->software, 3);
    liveIn($quetta, $this->software, 2);
    liveIn($this->lahore, $marketing, 3);
    liveIn($this->lahore, $sales, 1);

    $this->get('/software-technology-jobs-in-lahore')
        ->assertSee('/software-technology-jobs-in-karachi', false)
        ->assertSee('/marketing-jobs-in-lahore', false)
        ->assertSee(route('landing.city', 'lahore'), false)
        ->assertDontSee('/software-technology-jobs-in-quetta', false)
        ->assertDontSee('/sales-jobs-in-lahore', false);
});
