<?php

use App\Actions\Company\JobAllowance;
use App\Actions\Job\PublishJob;
use App\Enums\JobStatus;
use App\Filament\Resources\Companies\Pages\ViewCompany;
use App\Livewire\Auth\RegisterEmployer;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use App\Services\JobSearchService;
use App\Services\Search\JobFilters;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/** Spec §3.16: open posting, a free open-job allowance, and perks for verified companies. */
beforeEach(function () {
    Notification::fake();
    $this->company = Company::factory()->create();
    $this->owner = User::find($this->company->owner_id)->assignRole('employer');
});

function draftFor(Company $company, array $attributes = []): Job
{
    return Job::factory()->create(array_merge(['company_id' => $company->id, 'status' => JobStatus::DRAFT], $attributes));
}

function submit(Job $job, User $actor): Job
{
    return app(PublishJob::class)->handle($job, $actor)->refresh();
}

function signUp(string $email)
{
    return Livewire::test(RegisterEmployer::class)
        ->set('name', 'Bilal Ahmed')->set('company_name', 'Indus Logistics')->set('email', $email)
        ->set('password', 'a-long-password')->set('password_confirmation', 'a-long-password')
        ->set('terms', true)->call('register');
}

it('refuses throwaway inboxes at employer signup, subdomains included', function (string $email) {
    signUp($email)->assertHasErrors(['email']);
    expect(User::query()->where('email', $email)->exists())->toBeFalse();
})->with(['hr@mailinator.com', 'hr@eu.yopmail.com', 'HR@Guerrillamail.com']);

it('accepts free providers such as gmail at signup', function () {
    signUp('indus.hiring@gmail.com')->assertHasNoErrors();
    expect(User::query()->where('email', 'indus.hiring@gmail.com')->exists())->toBeTrue();
});

it('puts a clean job live at once for an unverified company', function () {
    $job = submit(draftFor($this->company), $this->owner);

    expect($job->status)->toBe(JobStatus::APPROVED);
});

it('still sends a job the scam check flags to a moderator', function () {
    $job = submit(draftFor($this->company, [
        'description' => '<p>'.str_repeat('Good role with growth. ', 10).'A registration fee of 5000 applies.</p>',
    ]), $this->owner);

    expect($job->status)->toBe(JobStatus::PENDING)->and($job->moderation_flags)->not->toBeEmpty();
});

it('allows the free number of open jobs, then refuses without a credit', function () {
    foreach (range(1, JobAllowance::free()) as $i) {
        submit(draftFor($this->company), $this->owner);
    }

    $extra = draftFor($this->company);
    expect(fn () => submit($extra, $this->owner))->toThrow(ValidationException::class)
        ->and($extra->refresh()->status)->toBe(JobStatus::DRAFT);
});

it('counts paused jobs, frees a slot on close, and ignores other companies', function () {
    Job::factory()->count(JobAllowance::free() - 1)->create(['company_id' => $this->company->id, 'status' => JobStatus::APPROVED]);
    $paused = Job::factory()->create(['company_id' => $this->company->id, 'status' => JobStatus::PAUSED]);
    Job::factory()->count(5)->create(['status' => JobStatus::APPROVED]); // another company's

    expect(app(JobAllowance::class)->openCount($this->company))->toBe(JobAllowance::free())
        ->and(fn () => submit(draftFor($this->company), $this->owner))->toThrow(ValidationException::class);

    $paused->forceFill(['status' => JobStatus::CLOSED])->save();
    expect(submit(draftFor($this->company), $this->owner)->status)->toBe(JobStatus::APPROVED);
});

it('spends one credit per job beyond the free ones', function () {
    Job::factory()->count(JobAllowance::free())->create(['company_id' => $this->company->id, 'status' => JobStatus::APPROVED]);
    $this->company->forceFill(['job_credits' => 1])->save();

    expect(submit(draftFor($this->company), $this->owner)->status)->toBe(JobStatus::APPROVED)
        ->and($this->company->refresh()->job_credits)->toBe(0)
        ->and(fn () => submit(draftFor($this->company), $this->owner))->toThrow(ValidationException::class);
});

it('charges nothing to resubmit a job that already holds a slot', function () {
    Job::factory()->count(JobAllowance::free() - 1)->create(['company_id' => $this->company->id, 'status' => JobStatus::APPROVED]);
    $returned = draftFor($this->company, ['status' => JobStatus::CHANGES_REQUESTED]);

    expect(submit($returned, $this->owner)->status)->toBe(JobStatus::APPROVED)
        ->and($this->company->refresh()->job_credits)->toBe(0);
});

it('lets only a moderator grant credits, and logs it', function () {
    $moderator = User::factory()->admin()->create()->assignRole('moderator');
    $allowance = app(JobAllowance::class);

    expect(fn () => $allowance->grant($this->company, $this->owner, 10, 'free gift'))->toThrow(AuthorizationException::class);

    $this->actingAs($moderator);
    Livewire::test(ViewCompany::class, ['record' => $this->company->getRouteKey()])
        ->callAction('jobCredits', data: ['credits' => 5, 'note' => 'Bank transfer #1042'])
        ->assertHasNoActionErrors();

    expect($this->company->refresh()->job_credits)->toBe(5)
        ->and(Activity::query()->where('description', 'job credits changed')->sole()->properties['note'])->toBe('Bank transfer #1042');
});

it('tells the employer how many free open jobs are in use', function () {
    Job::factory()->count(2)->create(['company_id' => $this->company->id, 'status' => JobStatus::APPROVED]);

    $this->actingAs($this->owner)->get('/employer/jobs')->assertOk()
        ->assertSee(__(':open of :free free open jobs in use.', ['open' => 2, 'free' => JobAllowance::free()]));
});

it('lists verified companies first in search, newest first within each', function () {
    $live = fn (Company $c, int $daysAgo) => Job::factory()->approved()->create([
        'company_id' => $c->id, 'published_at' => now()->subDays($daysAgo), 'expires_at' => now()->addDays(30),
    ]);
    $verified = Company::factory()->create(['is_verified' => true]);

    $newUnverified = $live($this->company, 0);
    $oldVerified = $live($verified, 5);
    $newVerified = $live($verified, 1);

    $ids = app(JobSearchService::class)->query(JobFilters::fromArray([]))->pluck('jobs.id')->all();

    expect($ids)->toBe([$newVerified->id, $oldVerified->id, $newUnverified->id]);
});
