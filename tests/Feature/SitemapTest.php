<?php

use App\Actions\Seo\GenerateSitemap;
use App\Enums\CompanyStatus;
use App\Enums\JobStatus;
use App\Models\City;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobCategory;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    $this->path = storage_path('framework/testing/sitemap-'.uniqid().'.xml');
    config(['rokz.seo.sitemap_path' => $this->path]);
});

afterEach(function () {
    File::delete($this->path);
});

/** @return list<string> */
function sitemapUrls(string $path): array
{
    $xml = simplexml_load_file($path);
    $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');

    return array_map('strval', $xml->xpath('//s:url/s:loc'));
}

it('lists live jobs, approved companies and the hubs, nothing else', function () {
    $company = Company::factory()->create();
    $live = Job::factory()->approved()->create(['company_id' => $company->id, 'expires_at' => now()->addWeek()]);
    $expired = Job::factory()->approved()->create(['company_id' => $company->id, 'expires_at' => now()->subDay()]);
    $draft = Job::factory()->create(['company_id' => $company->id]);
    $paused = Job::factory()->create(['company_id' => $company->id, 'status' => JobStatus::PAUSED]);
    $pendingCompany = Company::factory()->create(['status' => CompanyStatus::PENDING]);

    $count = app(GenerateSitemap::class)->handle();
    $urls = sitemapUrls($this->path);

    expect($urls)->toHaveCount($count)
        ->toContain(route('home'), route('jobs.index'), route('companies.index'), route('categories.index'))
        ->toContain(route('jobs.show', $live->slug), route('companies.show', $company->slug))
        ->not->toContain(route('jobs.show', $expired->slug))
        ->not->toContain(route('jobs.show', $draft->slug))
        ->not->toContain(route('jobs.show', $paused->slug))
        ->not->toContain(route('companies.show', $pendingCompany->slug));

    foreach ($urls as $url) {
        expect($url)->not->toContain('/candidate')->not->toContain('/employer')->not->toContain('/admin');
    }
});

it('adds landing pages only once they pass the three-job gate', function () {
    $lahore = City::factory()->create(['slug' => 'lahore']);
    $karachi = City::factory()->create(['slug' => 'karachi']);
    $software = JobCategory::factory()->create(['slug' => 'software-technology']);
    $make = fn (City $city, int $n) => Job::factory()->count($n)->approved()->create([
        'city_id' => $city->id, 'job_category_id' => $software->id, 'expires_at' => now()->addWeek(),
    ]);
    $make($lahore, 3);
    $make($karachi, 2);

    app(GenerateSitemap::class)->handle();

    expect(sitemapUrls($this->path))
        ->toContain(route('landing.city', 'lahore'), route('landing.category-city', ['category' => 'software-technology', 'city' => 'lahore']))
        ->not->toContain(route('landing.city', 'karachi'));
});

it('runs from the command and replaces the old file', function () {
    File::put($this->path, 'old');

    $this->artisan('rokz:sitemap')->assertSuccessful();

    expect(File::get($this->path))->toStartWith('<?xml')
        ->and(File::exists($this->path.'.tmp'))->toBeFalse();
});

it('is scheduled daily after job expiry', function () {
    $events = collect(app(Schedule::class)->events())
        ->mapWithKeys(fn ($e) => [str($e->command)->afterLast(' ')->toString() => $e->expression]);

    expect($events['rokz:sitemap'] ?? null)->toBe('30 0 * * *')
        ->and($events['rokz:expire-jobs'] ?? null)->toBe('10 0 * * *');
});
