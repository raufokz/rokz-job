<?php

use App\Enums\CompanyStatus;
use App\Enums\JobStatus;
use App\Enums\RemoteType;
use App\Enums\SalaryPeriod;
use App\Models\City;
use App\Models\Company;
use App\Models\EducationLevel;
use App\Models\ExperienceLevel;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Models\User;
use App\Services\JobSearchService;
use App\Services\Search\JobFilters;

function liveJob(array $attributes = []): Job
{
    return Job::factory()->approved()->create(array_merge(['expires_at' => now()->addDays(30)], $attributes));
}

/** @return list<int> */
function searchIds(array $input): array
{
    return app(JobSearchService::class)->query(JobFilters::fromArray($input))->pluck('jobs.id')->all();
}

it('finds jobs by keyword across title, description and requirements', function () {
    $title = liveJob(['title' => 'Laravel Developer']);
    $body = liveJob(['title' => 'Backend Engineer', 'description' => '<p>We build with Laravel and Vue.</p>']);
    $reqs = liveJob(['title' => 'PHP Engineer', 'requirements' => '<ul><li>Three years of Laravel</li></ul>']);
    liveJob(['title' => 'Accountant', 'description' => '<p>Ledgers and tax returns.</p>']);

    expect(searchIds(['q' => 'laravel']))->toEqualCanonicalizing([$title->id, $body->id, $reqs->id]);
});

it('matches word prefixes and needs every word', function () {
    $dev = liveJob(['title' => 'Senior Laravel Developer']);
    liveJob(['title' => 'Senior Accountant']);

    expect(searchIds(['q' => 'develop']))->toBe([$dev->id])
        ->and(searchIds(['q' => 'senior develop']))->toBe([$dev->id]);
});

it('ranks a title match above a passing mention', function () {
    $mention = liveJob(['title' => 'Office Manager', 'description' => '<p>Some marketing tasks.</p>', 'published_at' => now()]);
    $title = liveJob(['title' => 'Marketing Manager Marketing Lead', 'description' => '<p>Marketing plans and marketing budgets.</p>', 'published_at' => now()->subDays(3)]);

    expect(searchIds(['q' => 'marketing']))->toBe([$title->id, $mention->id]);
});

it('still finds short words the index cannot hold', function () {
    $qa = liveJob(['title' => 'QA Engineer']);
    liveJob(['title' => 'Data Engineer']);

    expect(searchIds(['q' => 'qa']))->toBe([$qa->id]);
});

it('ignores boolean operators typed by a visitor', function () {
    $job = liveJob(['title' => 'Laravel Developer']);

    expect(searchIds(['q' => '+laravel -developer "( *']))->toBe([$job->id]);
});

it('shows only live jobs of approved companies, to employers too', function () {
    $live = liveJob();
    liveJob(['status' => JobStatus::PENDING]);
    liveJob(['expires_at' => now()->subDay()]);
    liveJob(['status' => JobStatus::PAUSED]);
    liveJob(['company_id' => Company::factory()->create(['status' => CompanyStatus::SUSPENDED])->id]);

    // An employer's CompanyScope must not hide other companies' jobs on public pages.
    $employer = User::factory()->employer()->create();
    $this->actingAs($employer);

    expect(searchIds([]))->toBe([$live->id]);
});

it('orders newest first without a keyword', function () {
    $old = liveJob(['published_at' => now()->subDays(5)]);
    $new = liveJob(['published_at' => now()]);

    expect(searchIds([]))->toBe([$new->id, $old->id]);
});

it('filters by city, category, job type, level and education slug', function () {
    $lahore = City::factory()->create(['slug' => 'lahore']);
    $it = JobCategory::factory()->create(['slug' => 'software']);
    $full = JobType::factory()->create(['slug' => 'full-time']);
    $senior = ExperienceLevel::factory()->create(['slug' => 'senior']);
    $bachelor = EducationLevel::factory()->create(['slug' => 'bachelors']);

    $match = liveJob([
        'city_id' => $lahore->id, 'job_category_id' => $it->id, 'job_type_id' => $full->id,
        'experience_level_id' => $senior->id, 'education_level_id' => $bachelor->id,
    ]);
    $other = liveJob();

    expect(searchIds(['city' => 'lahore']))->toBe([$match->id])
        ->and(searchIds(['category' => 'software']))->toBe([$match->id])
        ->and(searchIds(['type' => 'full-time']))->toBe([$match->id])
        ->and(searchIds(['level' => 'senior']))->toBe([$match->id])
        ->and(searchIds(['education' => 'bachelors']))->toBe([$match->id])
        ->and(searchIds(['city' => 'nowhere']))->toBe([])
        ->and(searchIds([]))->toEqualCanonicalizing([$match->id, $other->id]);
});

it('filters by work mode, date posted and verified companies', function () {
    $remote = liveJob(['remote_type' => RemoteType::REMOTE, 'published_at' => now()->subHours(2)]);
    $old = liveJob(['remote_type' => RemoteType::ONSITE, 'published_at' => now()->subDays(10)]);
    $verified = Company::factory()->create(['is_verified' => true]);
    $byVerified = liveJob(['company_id' => $verified->id, 'published_at' => now()->subDays(3)]);

    expect(searchIds(['mode' => 'remote']))->toBe([$remote->id])
        ->and(searchIds(['posted' => '24h']))->toBe([$remote->id])
        ->and(searchIds(['posted' => '7d']))->toEqualCanonicalizing([$remote->id, $byVerified->id])
        ->and(searchIds(['posted' => '30d']))->toHaveCount(3)
        ->and(searchIds(['verified' => '1']))->toBe([$byVerified->id])
        ->and($old->id)->not->toBeIn(searchIds(['posted' => '7d']));
});

it('filters by shown salary and a monthly minimum in PKR', function () {
    $monthly = liveJob(['salary_min' => 150_000, 'salary_max' => 200_000, 'salary_period' => SalaryPeriod::MONTH]);
    $yearly = liveJob(['salary_min' => 2_400_000, 'salary_max' => 3_000_000, 'salary_period' => SalaryPeriod::YEAR]); // 250k a month
    $hourly = liveJob(['salary_min' => 500, 'salary_max' => 800, 'salary_period' => SalaryPeriod::HOUR]); // 140,800 a month
    $low = liveJob(['salary_min' => 40_000, 'salary_max' => 60_000]);
    $hidden = liveJob(['salary_min' => 300_000, 'salary_max' => 400_000, 'hide_salary' => true]);
    $usd = liveJob(['salary_min' => 3_000, 'salary_max' => 500_000, 'salary_currency' => 'USD']);
    $none = liveJob();

    expect(searchIds(['with_salary' => '1']))->toEqualCanonicalizing([$monthly->id, $yearly->id, $hourly->id, $low->id, $usd->id])
        ->and(searchIds(['salary_min' => '150000']))->toEqualCanonicalizing([$monthly->id, $yearly->id])
        ->and(searchIds(['salary_min' => '140000']))->toEqualCanonicalizing([$monthly->id, $yearly->id, $hourly->id])
        ->and(searchIds([]))->toContain($hidden->id, $none->id);
});

it('pages results and eager-loads what a job card needs', function () {
    foreach (range(1, 3) as $i) {
        liveJob();
    }

    $page = app(JobSearchService::class)->search(JobFilters::fromArray([]), perPage: 2);

    expect($page->total())->toBe(3)
        ->and($page->items())->toHaveCount(2)
        ->and($page->getCollection()->every(fn (Job $j) => $j->relationLoaded('company') && $j->relationLoaded('city') && $j->relationLoaded('jobType')))->toBeTrue();
});
