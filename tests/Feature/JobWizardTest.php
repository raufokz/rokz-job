<?php

use App\Enums\CompanyStatus;
use App\Enums\CompanyTrustTier;
use App\Enums\JobStatus;
use App\Livewire\Employer\JobWizard;
use App\Models\City;
use App\Models\Company;
use App\Models\EducationLevel;
use App\Models\ExperienceLevel;
use App\Models\Job;
use App\Models\JobCategory;
use App\Models\JobType;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

function employerOf(?Company $company = null, string $role = 'owner'): User
{
    $company ??= Company::factory()->create();

    if ($role === 'owner') {
        return User::find($company->owner_id)->assignRole('employer');
    }

    $user = User::factory()->employer()->create()->assignRole('employer');
    $company->users()->attach($user->id, ['role' => $role, 'joined_at' => now()]);

    return $user;
}

function stepOne(): array
{
    return [
        'title' => 'Senior Laravel Developer',
        'job_category_id' => JobCategory::factory()->create()->id,
        'job_type_id' => JobType::factory()->create()->id,
        'experience_level_id' => ExperienceLevel::factory()->create()->id,
        'education_level_id' => EducationLevel::factory()->create()->id,
        'vacancies' => 2,
        'min_experience_years' => 3,
    ];
}

function stepTwo(): array
{
    return [
        'description' => str_repeat('You will build and run the payroll APIs used by our customers. ', 4),
        'responsibilities' => "- Build APIs\n- Review code\n- Mentor juniors",
        'requirements' => "- 3 years of Laravel\n- MySQL",
        'benefits' => '',
    ];
}

function stepThree(): array
{
    return [
        'city_id' => City::factory()->create()->id,
        'remote_type' => 'hybrid',
        'salary_min' => 200000,
        'salary_max' => 300000,
        'salary_currency' => 'PKR',
        'salary_period' => 'month',
        'apply_method' => 'internal',
    ];
}

function fillStep($component, array $fields)
{
    foreach ($fields as $field => $value) {
        $component->set($field, $value);
    }

    return $component;
}

function wizardToPreview(User $employer)
{
    test()->actingAs($employer);
    $wizard = Livewire::test(JobWizard::class);

    foreach ([stepOne(), stepTwo(), stepThree()] as $fields) {
        fillStep($wizard, $fields)->call('continue')->assertHasNoErrors();
    }

    return $wizard->assertSet('step', 4);
}

it('saves a draft after step one, owned by the company, never by mass assignment', function () {
    $employer = employerOf();
    $this->actingAs($employer);

    fillStep(Livewire::test(JobWizard::class), stepOne())->call('continue')
        ->assertHasNoErrors()
        ->assertSet('step', 2);

    $job = Job::query()->sole();
    expect($job->status)->toBe(JobStatus::DRAFT)
        ->and($job->company_id)->toBe($employer->primaryCompany()->id)
        ->and($job->created_by)->toBe($employer->id)
        ->and($job->slug)->toStartWith('senior-laravel-developer-');
});

it('validates only the current step', function () {
    $this->actingAs(employerOf());

    Livewire::test(JobWizard::class)->call('continue')
        ->assertHasErrors(['title', 'job_category_id', 'job_type_id', 'experience_level_id', 'education_level_id'])
        ->assertHasNoErrors(['description', 'city_id'])
        ->assertSet('step', 1);
});

it('cleans the text and turns dash lines into a list', function () {
    $wizard = wizardToPreview(employerOf());

    $job = Job::query()->sole();
    expect($job->responsibilities)->toContain('<ul>')->toContain('<li>Build APIs</li>')
        ->and($job->benefits)->toBeNull();

    $wizard->assertSee('Build APIs')->assertSee('PKR 200,000 – 300,000 per month');
});

it('strips scripts out of the description', function () {
    $this->actingAs(employerOf());
    $wizard = fillStep(Livewire::test(JobWizard::class), stepOne())->call('continue');
    fillStep($wizard, [...stepTwo(), 'description' => str_repeat('Real text here. ', 12).'<script>alert(1)</script>'])->call('continue');

    expect(Job::query()->sole()->description)->not->toContain('<script');
});

it('puts a new unverified company job live at once', function () {
    wizardToPreview(employerOf())->call('submit')->assertHasNoErrors()->assertRedirect(route('employer.jobs'));

    $job = Job::query()->sole();
    expect($job->status)->toBe(JobStatus::APPROVED)->and($job->published_at)->not->toBeNull();
});

it('puts a trusted company job live at once with a 60 day expiry', function () {
    $company = Company::factory()->create(['trust_tier' => CompanyTrustTier::TIER_2]);
    wizardToPreview(employerOf($company))->call('submit')->assertHasNoErrors();

    $job = Job::query()->sole();
    expect($job->status)->toBe(JobStatus::APPROVED)
        ->and($job->approved_by)->toBeNull()
        ->and($job->expires_at->isSameDay(now()->addDays(60)))->toBeTrue();
});

it('needs the link or email that matches the apply method', function () {
    $this->actingAs(employerOf());
    $wizard = Livewire::test(JobWizard::class);
    fillStep($wizard, stepOne())->call('continue');
    fillStep($wizard, stepTwo())->call('continue');

    fillStep($wizard, [...stepThree(), 'apply_method' => 'external_url', 'external_url' => ''])->call('continue')
        ->assertHasErrors(['external_url' => 'required_if']);
    fillStep($wizard, ['apply_method' => 'email', 'apply_email' => 'not-an-email'])->call('continue')
        ->assertHasErrors(['apply_email']);
});

it('rejects a salary range that runs backwards', function () {
    $this->actingAs(employerOf());
    $wizard = Livewire::test(JobWizard::class);
    fillStep($wizard, stepOne())->call('continue');
    fillStep($wizard, stepTwo())->call('continue');

    fillStep($wizard, [...stepThree(), 'salary_min' => 300000, 'salary_max' => 100000])->call('continue')
        ->assertHasErrors(['salary_max']);
});

it('stops a company at 20 submissions a day', function () {
    $employer = employerOf();
    RateLimiter::increment('job-post:company:'.$employer->primaryCompany()->id, amount: 20);

    wizardToPreview($employer)->call('submit')->assertHasErrors('job');
    expect(Job::query()->sole()->status)->toBe(JobStatus::DRAFT);
});

it('blocks a pending company and an interviewer from posting', function (string $case) {
    $company = Company::factory()->create(['status' => $case === 'pending company' ? CompanyStatus::PENDING : CompanyStatus::APPROVED]);
    $employer = employerOf($company, $case === 'interviewer' ? 'interviewer' : 'owner');
    $this->actingAs($employer);

    Livewire::test(JobWizard::class)->assertSee(__('You cannot post jobs yet'));
    fillStep(Livewire::test(JobWizard::class), stepOne())->call('continue')->assertForbidden();
})->with(['pending company', 'interviewer']);

it('lets a recruiter post for the company', function () {
    wizardToPreview(employerOf(role: 'recruiter'))->call('submit')->assertHasNoErrors();
});

it('reopens a draft with the text back as plain lines', function () {
    $employer = employerOf();
    wizardToPreview($employer);
    $job = Job::query()->sole();

    Livewire::test(JobWizard::class, ['job' => $job])
        ->assertSet('responsibilities', "- Build APIs\n- Review code\n- Mentor juniors")
        ->assertSet('reached', 4);
});

it('will not edit a job that is waiting for review', function () {
    wizardToPreview(employerOf())->call('submit');
    $job = Job::query()->sole();

    Livewire::test(JobWizard::class, ['job' => $job])->assertSee(__('This job can no longer be edited'));
});

it('never opens another company job, even by id', function () {
    $other = Job::factory()->create();
    $this->actingAs(employerOf());

    $this->get(route('employer.jobs.edit', $other->id))->assertNotFound();
});

it('does not skip ahead past steps not yet reached', function () {
    $this->actingAs(employerOf());

    Livewire::test(JobWizard::class)->call('goTo', 4)->assertSet('step', 1);
});

it('sends the employer back to the step with the problem on submit', function () {
    $wizard = wizardToPreview(employerOf());

    $wizard->set('title', '')->call('submit')->assertHasErrors('title')->assertSet('step', 1);
});

it('renders the create page', function () {
    $this->actingAs(employerOf())->get('/employer/jobs/create')->assertOk()->assertSee(__('Step :step of :total: :name', ['step' => 1, 'total' => 4, 'name' => __('Basics')]));
});
