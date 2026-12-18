<?php

use App\Actions\Job\ApproveJob;
use App\Actions\Job\PublishJob;
use App\Actions\Job\RejectJob;
use App\Enums\ApplyMethod;
use App\Enums\CompanyTrustTier;
use App\Enums\JobStatus;
use App\Enums\RejectionReason;
use App\Filament\Resources\Jobs\Pages\ListJobs;
use App\Filament\Resources\Jobs\Pages\ViewJob;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use App\Services\ScamHeuristicService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    $this->moderator = User::factory()->admin()->create()->assignRole('moderator');
});

function pendingJob(array $attributes = []): Job
{
    return Job::factory()->create(['status' => JobStatus::PENDING, 'submitted_at' => now(), ...$attributes]);
}

/** A finished draft of an approved company, submitted by its owner. */
function submitDraft(array $attributes = [], CompanyTrustTier $tier = CompanyTrustTier::TIER_0): Job
{
    $company = Company::factory()->create(['trust_tier' => $tier]);
    $owner = User::find($company->owner_id)->assignRole('employer');
    $job = Job::factory()->create([
        'company_id' => $company->id,
        'description' => '<p>'.str_repeat('Build and run our payroll APIs. ', 10).'</p>',
        'duplicate_hash' => hash('sha256', 'job-'.fake()->uuid()),
        ...$attributes,
    ]);

    test()->actingAs($owner);

    return app(PublishJob::class)->handle($job, $owner)->refresh();
}

it('approves a pending job with a 60 day expiry and logs who did it', function () {
    $job = pendingJob();

    app(ApproveJob::class)->handle($job, $this->moderator);

    expect($job->refresh())
        ->status->toBe(JobStatus::APPROVED)
        ->approved_by->toBe($this->moderator->id)
        ->and($job->expires_at->isSameDay(now()->addDays(60)))->toBeTrue();
});

it('rejects with a reason and keeps the note for the employer', function () {
    $job = pendingJob();

    app(RejectJob::class)->reject($job, $this->moderator, RejectionReason::ASKS_FOR_MONEY, 'The post asks for a security deposit.');

    expect($job->refresh())
        ->status->toBe(JobStatus::REJECTED)
        ->rejection_reason_code->toBe('asks_for_money')
        ->rejection_note->toContain('deposit')
        ->and($job->status->isEditable())->toBeTrue();
});

it('needs a note when the reason is Other', function () {
    app(RejectJob::class)->reject(pendingJob(), $this->moderator, RejectionReason::OTHER);
})->throws(InvalidArgumentException::class);

it('needs a real note to request changes', function () {
    app(RejectJob::class)->requestChanges(pendingJob(), $this->moderator, 'fix');
})->throws(InvalidArgumentException::class);

it('sends a job back for changes', function () {
    $job = pendingJob();

    app(RejectJob::class)->requestChanges($job, $this->moderator, 'Please add the salary range.');

    expect($job->refresh()->status)->toBe(JobStatus::CHANGES_REQUESTED);
});

it('only decides jobs that are waiting for review', function () {
    app(ApproveJob::class)->handle(Job::factory()->approved()->create(), $this->moderator);
})->throws(InvalidArgumentException::class);

it('never lets an employer approve their own job', function () {
    $job = pendingJob();
    $owner = User::find($job->company->owner_id);

    app(ApproveJob::class)->handle($job, $owner);
})->throws(AuthorizationException::class);

it('flags money requests, messaging apps, phone numbers and free apply emails', function () {
    $job = Job::factory()->make([
        'description' => '<p>Pay a registration fee of 2000. WhatsApp 0300-1234567.</p>',
        'apply_method' => ApplyMethod::EMAIL,
        'apply_email' => 'jobs@gmail.com',
    ]);

    $flags = app(ScamHeuristicService::class)->flags($job);

    expect($flags)->toHaveCount(4);
});

it('raises no flag on an ordinary job', function () {
    $job = Job::factory()->make(['description' => '<p>Build APIs with Laravel and MySQL.</p>']);

    expect(app(ScamHeuristicService::class)->flags($job))->toBe([]);
});

it('stores flags on submit and keeps a flagged trusted job out of auto-approval', function () {
    $job = submitDraft(['description' => '<p>'.str_repeat('Great job. ', 20).'Security deposit required.</p>'], CompanyTrustTier::TIER_2);

    expect($job->status)->toBe(JobStatus::PENDING)
        ->and($job->moderation_flags)->toHaveCount(1)
        ->and($job->submitted_at)->not->toBeNull();
});

it('auto-approves a clean job from a trusted company', function () {
    expect(submitDraft(tier: CompanyTrustTier::TIER_2)->status)->toBe(JobStatus::APPROVED);
});

it('flags a job that repeats another live posting', function () {
    $hash = hash('sha256', 'same-job');
    $existing = Job::factory()->approved()->create(['duplicate_hash' => $hash]);

    $job = submitDraft(['duplicate_hash' => $hash]);

    expect($job->moderation_flags[0])->toContain('#'.$existing->id);
});

it('shows the oldest pending jobs to a moderator and approves from the row', function () {
    $newer = pendingJob(['submitted_at' => now()]);
    $older = pendingJob(['submitted_at' => now()->subDay()]);
    $live = Job::factory()->approved()->create();
    $this->actingAs($this->moderator);

    Livewire::test(ListJobs::class)
        ->assertCanSeeTableRecords([$older, $newer], inOrder: true)
        ->assertCanNotSeeTableRecords([$live])
        ->callTableAction('approve', $older);

    expect($older->refresh()->status)->toBe(JobStatus::APPROVED);
});

it('bulk rejects only the selected jobs that are pending', function () {
    $a = pendingJob();
    $b = pendingJob();
    $this->actingAs($this->moderator);

    Livewire::test(ListJobs::class)
        ->callTableBulkAction('bulkReject', [$a, $b], data: ['reason' => 'spam']);

    expect($a->refresh()->status)->toBe(JobStatus::REJECTED)
        ->and($b->refresh()->status)->toBe(JobStatus::REJECTED);
});

it('asks for a note in the modal when the reason is Other', function () {
    $job = pendingJob();
    $this->actingAs($this->moderator);

    Livewire::test(ViewJob::class, ['record' => $job->getRouteKey()])
        ->callAction('reject', data: ['reason' => 'other', 'note' => ''])
        ->assertHasActionErrors(['note' => 'required']);

    expect($job->refresh()->status)->toBe(JobStatus::PENDING);
});

it('shows the warnings on the job page', function () {
    $job = pendingJob(['moderation_flags' => ['Mentions "security deposit"']]);
    $this->actingAs($this->moderator);

    $this->get("/admin/jobs/{$job->id}")->assertOk()->assertSee('Mentions')->assertSee(__('Shortcuts: A approve, R reject, C request changes'));
});

it('has no create, edit or delete for jobs in the panel', function () {
    $this->actingAs($this->moderator);

    $this->get('/admin/jobs/create')->assertNotFound();
    expect($this->moderator->can('delete', pendingJob()))->toBeFalse()
        ->and($this->moderator->can('update', pendingJob()))->toBeFalse();
});

it('refuses to submit a draft that has no city yet', function () {
    $company = Company::factory()->create();
    $owner = User::find($company->owner_id)->assignRole('employer');
    $job = Job::factory()->create(['company_id' => $company->id, 'city_id' => null, 'country_id' => null]);
    $this->actingAs($owner);

    expect(fn () => app(PublishJob::class)->handle($job, $owner))->toThrow(ValidationException::class)
        ->and($job->refresh()->status)->toBe(JobStatus::DRAFT);
});
