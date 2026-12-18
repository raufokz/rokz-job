<?php

use App\Actions\Job\ChangeJobLifecycle;
use App\Enums\JobStatus;
use App\Livewire\Employer\JobsIndex;
use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Livewire\Livewire;

function companyOwner(): User
{
    return User::find(Company::factory()->create()->owner_id)->assignRole('employer');
}

function jobOf(User $owner, JobStatus $status, array $attributes = []): Job
{
    return Job::factory()->create([
        'company_id' => $owner->primaryCompany()->id,
        'status' => $status,
        ...$attributes,
    ]);
}

it('lists only this company jobs', function () {
    $owner = companyOwner();
    $mine = jobOf($owner, JobStatus::APPROVED, ['title' => 'My live job']);
    Job::factory()->approved()->create(['title' => 'Someone else job']);
    $this->actingAs($owner);

    Livewire::test(JobsIndex::class)->assertSee('My live job')->assertDontSee('Someone else job');
});

it('filters by status group', function () {
    $owner = companyOwner();
    jobOf($owner, JobStatus::DRAFT, ['title' => 'A draft']);
    jobOf($owner, JobStatus::APPROVED, ['title' => 'A live one']);
    $this->actingAs($owner);

    Livewire::test(JobsIndex::class)
        ->set('filter', 'drafts')->assertSee('A draft')->assertDontSee('A live one')
        ->set('filter', 'not-a-filter')->assertSet('filter', 'all');
});

it('shows the empty state with a way forward', function () {
    $this->actingAs(companyOwner());

    Livewire::test(JobsIndex::class)->assertSee(__('No jobs yet'))->assertSee(__('Post a job'));
});

it('pauses, resumes and closes a live job', function () {
    $owner = companyOwner();
    $job = jobOf($owner, JobStatus::APPROVED, ['expires_at' => now()->addDays(10)]);
    $this->actingAs($owner);

    $list = Livewire::test(JobsIndex::class)->call('pause', $job->id);
    expect($job->refresh()->status)->toBe(JobStatus::PAUSED);

    $list->call('resume', $job->id);
    expect($job->refresh()->status)->toBe(JobStatus::APPROVED);

    $list->call('ask', 'close', $job->id)->call('confirm');
    expect($job->refresh())->status->toBe(JobStatus::CLOSED)->closed_at->not->toBeNull();
});

it('names how many applicants stay when closing', function () {
    $owner = companyOwner();
    $job = jobOf($owner, JobStatus::APPROVED);
    Application::factory()->count(2)->create(['job_id' => $job->id, 'company_id' => $job->company_id]);
    $this->actingAs($owner);

    Livewire::test(JobsIndex::class)->call('ask', 'close', $job->id)
        ->assertSee('Its 2 applicants stay in your list');
});

it('resumes a paused job that ran out of time as expired', function () {
    $owner = companyOwner();
    $job = jobOf($owner, JobStatus::PAUSED, ['expires_at' => now()->subDay()]);

    app(ChangeJobLifecycle::class)->resume($job, $owner);

    expect($job->refresh()->status)->toBe(JobStatus::EXPIRED);
});

it('deletes drafts only, softly', function () {
    $owner = companyOwner();
    $draft = jobOf($owner, JobStatus::DRAFT);
    $this->actingAs($owner);

    Livewire::test(JobsIndex::class)->call('ask', 'delete', $draft->id)->call('confirm');
    expect(Job::withTrashed()->find($draft->id)->trashed())->toBeTrue();

    app(ChangeJobLifecycle::class)->deleteDraft(jobOf($owner, JobStatus::APPROVED), $owner);
})->throws(InvalidArgumentException::class);

it('duplicates a job into a new draft and opens it', function () {
    $owner = companyOwner();
    $job = jobOf($owner, JobStatus::CLOSED, ['title' => 'Backend Developer']);
    $this->actingAs($owner);

    $list = Livewire::test(JobsIndex::class)->call('duplicate', $job->id);

    $copy = Job::query()->where('status', JobStatus::DRAFT)->sole();
    expect($copy->title)->toBe('Copy of Backend Developer')
        ->and($copy->company_id)->toBe($job->company_id)
        ->and($copy->rejection_note)->toBeNull();
    $list->assertRedirect(route('employer.jobs.edit', $copy));
});

it('cannot touch another company job by id', function () {
    $other = Job::factory()->approved()->create();
    $this->actingAs(companyOwner());

    // CompanyScope hides it entirely: 404 over HTTP.
    expect(fn () => Livewire::test(JobsIndex::class)->call('pause', $other->id))
        ->toThrow(ModelNotFoundException::class);
    expect($other->refresh()->status)->toBe(JobStatus::APPROVED);
});

it('lets an interviewer look but not change anything', function () {
    $owner = companyOwner();
    $job = jobOf($owner, JobStatus::APPROVED);
    $interviewer = User::factory()->employer()->create()->assignRole('employer');
    $owner->primaryCompany()->users()->attach($interviewer->id, ['role' => 'interviewer', 'joined_at' => now()]);
    $this->actingAs($interviewer);

    Livewire::test(JobsIndex::class)->assertSee($job->title)->assertDontSee(__('Pause'))
        ->call('pause', $job->id)->assertForbidden();
});

it('shows the moderator note on a job sent back', function () {
    $owner = companyOwner();
    jobOf($owner, JobStatus::CHANGES_REQUESTED, ['rejection_note' => 'Please add the salary range.']);
    $this->actingAs($owner);

    Livewire::test(JobsIndex::class)->assertSee('Please add the salary range.')->assertSee(__('Fix and resubmit'));
});

it('renders the jobs page', function () {
    $this->actingAs(companyOwner())->get('/employer/jobs')->assertOk()->assertSee(__('Everything your company has posted.'));
});
