<?php

use App\Actions\Job\SaveGovernmentJob;
use App\Enums\JobStatus;
use App\Filament\Resources\GovernmentJobs\Pages\CreateGovernmentJob;
use App\Filament\Resources\GovernmentJobs\Pages\ListGovernmentJobs;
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
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** Spec §3.17: government jobs, copied by staff from official advertisements. */
beforeEach(function () {
    $this->moderator = User::factory()->admin()->create()->assignRole('moderator');
    $this->save = app(SaveGovernmentJob::class);
    $this->department = $this->save->department(['name' => 'Punjab Public Service Commission', 'website' => 'https://ppsc.gop.pk'], $this->moderator);
});

function govtJobData(Company $department, array $overrides = []): array
{
    return array_merge([
        'company_id' => $department->id,
        'title' => 'Assistant Director (BPS-17)',
        'vacancies' => 12,
        'job_category_id' => JobCategory::factory()->create()->id,
        'job_type_id' => JobType::factory()->create()->id,
        'experience_level_id' => ExperienceLevel::factory()->create()->id,
        'education_level_id' => EducationLevel::factory()->create()->id,
        'city_id' => City::factory()->create()->id,
        'description' => '<p>Apply online at the PPSC portal. Written test and interview by PPSC.</p><script>alert(1)</script>',
        'requirements' => '<ul><li>Master degree in a relevant field</li></ul>',
        'last_date' => now('Asia/Karachi')->addDays(20)->format('Y-m-d'),
        'apply_url' => 'https://ppsc.gop.pk/apply',
        'source_url' => 'https://ppsc.gop.pk/ads/45-2026.pdf',
        'source_reference' => 'PPSC Advertisement No. 45/2026',
    ], $overrides);
}

it('creates a verified, approved government department', function () {
    expect($this->department->is_government)->toBeTrue()
        ->and($this->department->is_verified)->toBeTrue()
        ->and($this->department->status->value)->toBe('approved')
        ->and(fn () => $this->save->department(['name' => 'Punjab Public Service Commission'], $this->moderator))->toThrow(ValidationException::class);
});

it('puts a government job live at once, closing at the end of the last date in Pakistan time', function () {
    $last = now('Asia/Karachi')->addDays(20);
    $job = $this->save->handle(null, govtJobData($this->department, ['last_date' => $last->format('Y-m-d')]), $this->moderator);

    expect($job->status)->toBe(JobStatus::APPROVED)
        ->and($job->approved_by)->toBe($this->moderator->id)
        ->and($job->source_reference)->toBe('PPSC Advertisement No. 45/2026')
        ->and($job->description)->not->toContain('<script')
        ->and($job->expires_at->equalTo($last->copy()->endOfDay()->utc()->startOfSecond()))->toBeTrue()
        ->and(Activity::query()->where('description', 'government job added')->exists())->toBeTrue();
});

it('refuses a job without an official source, a past last date, or a non-government company', function (array $overrides, string $field) {
    try {
        $this->save->handle(null, govtJobData($this->department, $overrides), $this->moderator);
        $this->fail('Expected a validation error.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey($field);
    }
    expect(Job::query()->withoutGlobalScopes()->count())->toBe(0);
})->with([
    'no source link' => [['source_url' => ''], 'source_url'],
    'no source name' => [['source_reference' => ''], 'source_reference'],
    'last date passed' => [['last_date' => now('Asia/Karachi')->subDay()->format('Y-m-d')], 'last_date'],
    'apply link not https' => [['apply_url' => 'http://ppsc.gop.pk/apply'], 'apply_url'],
    'private company' => [['company_id' => fn () => Company::factory()->create()->id], 'company_id'],
]);

it('lets only staff add government jobs and departments', function () {
    $employer = User::find(Company::factory()->create()->owner_id);

    expect(fn () => $this->save->handle(null, govtJobData($this->department), $employer))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->save->department(['name' => 'Fake Ministry'], $employer))->toThrow(AuthorizationException::class);
});

it('takes no slot from the free allowance and skips the review queue', function () {
    foreach (range(1, 5) as $i) {
        $this->save->handle(null, govtJobData($this->department, ['title' => "Lecturer {$i}"]), $this->moderator);
    }

    expect(Job::query()->withoutGlobalScopes()->where('status', JobStatus::APPROVED)->count())->toBe(5);
});

it('shows the source, the official apply link and JobPosting on the job page', function () {
    $job = $this->save->handle(null, govtJobData($this->department), $this->moderator);

    $html = $this->get('/jobs/'.$job->slug)->assertOk()
        ->assertSee(__('Government job'))
        ->assertSee(__('Source: :source', ['source' => 'PPSC Advertisement No. 45/2026']))
        ->assertSee('href="https://ppsc.gop.pk/ads/45-2026.pdf"', false)
        ->assertSee(__('Apply on the official site'))
        ->assertSee(__('Last date'))
        ->getContent();

    expect($html)->toContain('"@type":"JobPosting"')->toContain('Punjab Public Service Commission');
});

it('sends candidates to the official ad when there is no apply link', function () {
    $job = $this->save->handle(null, govtJobData($this->department, ['apply_url' => '']), $this->moderator);

    $this->get('/jobs/'.$job->slug)->assertOk()
        ->assertSee(__('Apply as the official advertisement says'))
        ->assertDontSee(__('Apply on the official site'));
});

it('closes early, edits keep the source, and ends up out of search', function () {
    $job = $this->save->handle(null, govtJobData($this->department), $this->moderator);
    $job = $this->save->handle($job, govtJobData($this->department, ['vacancies' => 15, 'source_reference' => 'PPSC Corrigendum 45-A/2026']), $this->moderator);

    expect($job->vacancies)->toBe(15)->and($job->source_reference)->toBe('PPSC Corrigendum 45-A/2026');

    $this->save->close($job, $this->moderator);
    expect($job->refresh()->status)->toBe(JobStatus::CLOSED)
        ->and(app(JobSearchService::class)->query(new JobFilters(government: true))->count())->toBe(0);
});

it('filters search to government jobs', function () {
    $govt = $this->save->handle(null, govtJobData($this->department), $this->moderator);
    Job::factory()->approved()->create(['expires_at' => now()->addDays(30)]);

    $ids = app(JobSearchService::class)->query(JobFilters::fromArray(['govt' => '1']))->pluck('jobs.id')->all();

    expect($ids)->toBe([$govt->id]);
    $this->get('/jobs?govt=1')->assertOk()->assertSee('Assistant Director (BPS-17)');
});

it('keeps /government-jobs out of the index until enough jobs are live', function () {
    $this->get('/government-jobs')->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false)
        ->assertSee(__('No open jobs here right now'));

    foreach (range(1, (int) config('rokz.seo.landing_min_jobs')) as $i) {
        $this->save->handle(null, govtJobData($this->department, ['title' => "Lecturer {$i}"]), $this->moderator);
    }

    $this->get('/government-jobs')->assertOk()
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('Punjab Public Service Commission')
        ->assertSee('Lecturer 1');
});

it('adds a government job from the admin panel', function () {
    $this->actingAs($this->moderator)->get('/admin/government-jobs/create')->assertOk();
    $data = govtJobData($this->department);

    Livewire::test(CreateGovernmentJob::class)
        ->fillForm($data)
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Job::query()->withoutGlobalScopes()->where('title', 'Assistant Director (BPS-17)')->exists())->toBeTrue();
    Livewire::test(ListGovernmentJobs::class)->assertCanSeeTableRecords(Job::query()->withoutGlobalScopes()->get());
});

it('reports a missing source as a form error in the admin panel', function () {
    $this->actingAs($this->moderator)->get('/admin/government-jobs')->assertOk();

    Livewire::test(CreateGovernmentJob::class)
        ->fillForm(govtJobData($this->department, ['source_url' => '']))
        ->call('create')
        ->assertHasFormErrors(['source_url']);
});

it('hides the government jobs admin from employers', function () {
    $this->actingAs(User::find(Company::factory()->create()->owner_id));

    $this->get('/admin/government-jobs')->assertForbidden();
});
