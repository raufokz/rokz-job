<?php

use App\Actions\Seo\GenerateSitemap;
use App\Enums\SalaryPeriod;
use App\Models\Job;
use App\Models\JobCategory;
use App\Services\SalaryGuideService;
use Illuminate\Support\Facades\File;

function paidJobs(JobCategory $category, array $monthlyMins, array $extra = []): void
{
    foreach ($monthlyMins as $min) {
        Job::factory()->approved()->create(array_merge([
            'job_category_id' => $category->id,
            'expires_at' => now()->addWeek(),
            'salary_min' => $min,
            'salary_max' => null,
            'salary_currency' => 'PKR',
            'salary_period' => SalaryPeriod::MONTH,
            'hide_salary' => false,
        ], $extra));
    }
}

beforeEach(function () {
    $this->software = JobCategory::factory()->create(['name' => 'Software', 'slug' => 'software-technology']);
});

it('serves the employer page, indexable, with only true claims and FAQ schema', function () {
    $this->get('/for-employers')
        ->assertOk()
        ->assertSee('Post jobs free and hire in Pakistan')
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<link rel="canonical" href="'.route('for-employers').'">', false)
        ->assertSee('"@type":"FAQPage"', false)
        ->assertSee(__(':days days', ['days' => config('rokz.jobs.lifetime_days')]))
        ->assertSee(route('register.employer'), false);
});

it('stays out of the index with an empty state until a category has enough salary data', function () {
    paidJobs($this->software, [100000, 120000, 140000, 160000]);

    $this->get('/salary-guide')
        ->assertOk()
        ->assertSee(__('Not enough salary data yet'))
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    paidJobs($this->software, [180000]);

    $this->get('/salary-guide')
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('Software')
        ->assertSee('PKR 140,000')
        ->assertSee('PKR 120,000 – 160,000');
});

it('counts only live, PKR, shown salaries and converts every period to a month', function () {
    paidJobs($this->software, [100000, 100000, 100000]);
    // 500/hour × 176 hours = 88,000 a month; 1,200,000 a year = 100,000 a month.
    paidJobs($this->software, [500], ['salary_period' => SalaryPeriod::HOUR]);
    paidJobs($this->software, [1200000], ['salary_period' => SalaryPeriod::YEAR]);
    // None of these may count.
    paidJobs($this->software, [9000000], ['hide_salary' => true]);
    paidJobs($this->software, [9000000], ['salary_currency' => 'USD']);
    paidJobs($this->software, [9000000], ['expires_at' => now()->subDay()]);

    $row = app(SalaryGuideService::class)->rows()->sole();

    expect($row['jobs'])->toBe(5)
        ->and($row['median'])->toBe(100000)
        ->and($row['low'])->toBe(100000)
        ->and($row['high'])->toBe(100000);
});

it('uses the middle of a pay range', function () {
    paidJobs($this->software, array_fill(0, 5, 100000), ['salary_max' => 200000]);

    expect(app(SalaryGuideService::class)->rows()->sole()['median'])->toBe(150000);
});

it('lists the employer page always and the salary guide only once it has figures', function () {
    $path = storage_path('framework/testing/sitemap-'.uniqid().'.xml');
    config(['rokz.seo.sitemap_path' => $path]);

    app(GenerateSitemap::class)->handle();
    expect(File::get($path))->toContain(route('for-employers'))->not->toContain(route('salary-guide'));

    paidJobs($this->software, array_fill(0, 5, 100000));
    app(GenerateSitemap::class)->handle();
    expect(File::get($path))->toContain(route('salary-guide'));

    File::delete($path);
});

it('links both pages from the footer', function () {
    $this->get('/')->assertSee(route('for-employers'), false)->assertSee(route('salary-guide'), false);
});
