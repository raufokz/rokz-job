<?php

use App\Actions\Job\ReportJob;
use App\Actions\Job\ResolveJobReport;
use App\Enums\JobReportReason;
use App\Enums\JobReportStatus;
use App\Enums\JobStatus;
use App\Livewire\Candidate\SavedJobs;
use App\Livewire\Public\JobActions;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobReport;
use App\Models\SavedJob;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

function savableJob(array $attributes = []): Job
{
    return Job::factory()->approved()->create(array_merge(['expires_at' => now()->addWeek()], $attributes));
}

it('lets a candidate save and unsave a job from its page', function () {
    $candidate = User::factory()->candidate()->create();
    $job = savableJob();

    Livewire::actingAs($candidate)->test(JobActions::class, ['job' => $job])
        ->call('toggleSave')
        ->assertSee(__('Saved'));
    expect(SavedJob::query()->where('user_id', $candidate->id)->where('job_id', $job->id)->exists())->toBeTrue();

    Livewire::actingAs($candidate)->test(JobActions::class, ['job' => $job])->call('toggleSave');
    expect(SavedJob::query()->count())->toBe(0);
});

it('does not let an employer save jobs', function () {
    Livewire::actingAs(User::factory()->employer()->create())
        ->test(JobActions::class, ['job' => savableJob()])
        ->assertDontSee(__('Save job'))
        ->call('toggleSave')
        ->assertForbidden();
    expect(SavedJob::query()->count())->toBe(0);
});

it('cannot save a job that is no longer open', function () {
    Livewire::actingAs(User::factory()->candidate()->create())
        ->test(JobActions::class, ['job' => savableJob(['status' => JobStatus::CLOSED])])
        ->call('toggleSave')
        ->assertForbidden();
    expect(SavedJob::query()->count())->toBe(0);
});

it('sends guests to sign in and back to the job', function () {
    $job = savableJob();

    $this->get('/jobs/'.$job->slug)->assertSee(route('jobs.sign-in', $job->slug));
    $this->get(route('jobs.sign-in', $job->slug))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->candidate()->create())
        ->get(route('jobs.sign-in', $job->slug))->assertRedirect(route('jobs.show', $job->slug));
});

it('lists saved jobs, marks ended ones and removes on request', function () {
    $candidate = User::factory()->candidate()->create();
    $open = savableJob(['title' => 'Open Saved Role']);
    $ended = savableJob(['title' => 'Ended Saved Role']);
    foreach ([$open, $ended] as $job) {
        (new SavedJob)->forceFill(['user_id' => $candidate->id, 'job_id' => $job->id])->save();
    }
    $ended->forceFill(['status' => JobStatus::CLOSED])->save();
    (new SavedJob)->forceFill(['user_id' => User::factory()->candidate()->create()->id, 'job_id' => savableJob(['title' => 'Someone Else Role'])->id])->save();

    $this->actingAs($candidate)->get('/candidate/saved-jobs')
        ->assertOk()
        ->assertSee('Open Saved Role')
        ->assertSee('Ended Saved Role')
        ->assertSee(__('No longer open'))
        ->assertDontSee('Someone Else Role');

    Livewire::actingAs($candidate)->test(SavedJobs::class)
        ->call('remove', $open->id)
        ->assertSee(__('":title" was removed from your saved jobs.', ['title' => 'Open Saved Role']))
        ->assertDontSee(route('jobs.show', $open->slug));
    expect(SavedJob::query()->where('user_id', $candidate->id)->count())->toBe(1);
});

it('has an empty state for saved jobs and keeps employers out', function () {
    $this->actingAs(User::factory()->candidate()->create())->get('/candidate/saved-jobs')->assertSee(__('No saved jobs yet'));
    $this->actingAs(User::factory()->employer()->create())->get('/candidate/saved-jobs')->assertRedirect();
});

it('records a report once per user and job', function () {
    $user = User::factory()->candidate()->create();
    $job = savableJob();

    Livewire::actingAs($user)->test(JobActions::class, ['job' => $job])
        ->set('reason', JobReportReason::ASKS_FOR_MONEY->value)
        ->call('report')
        ->assertHasNoErrors()
        ->assertDispatched('close-modal', name: 'report-job')
        ->assertSee(__('Thank you. A moderator will review this job.'));

    $report = JobReport::query()->sole();
    expect($report->status)->toBe(JobReportStatus::PENDING)
        ->and($report->reported_by)->toBe($user->id)
        ->and($report->reason_code)->toBe(JobReportReason::ASKS_FOR_MONEY);

    Livewire::actingAs($user)->test(JobActions::class, ['job' => $job])
        ->set('reason', JobReportReason::SCAM->value)
        ->call('report')
        ->assertHasErrors('reason');
    expect(JobReport::query()->count())->toBe(1);
});

it('needs details for "something else" and a known reason', function () {
    $component = Livewire::actingAs(User::factory()->candidate()->create())->test(JobActions::class, ['job' => savableJob()]);

    $component->set('reason', JobReportReason::OTHER->value)->call('report')->assertHasErrors('description');
    $component->set('reason', 'made-up')->call('report')->assertHasErrors('reason');
    expect(JobReport::query()->count())->toBe(0);
});

it('does not let staff report their own company\'s job', function () {
    $company = Company::factory()->create();
    $employer = User::query()->findOrFail($company->owner_id);
    $job = savableJob(['company_id' => $company->id]);

    expect(fn () => app(ReportJob::class)->handle($employer, $job, JobReportReason::SCAM, null))
        ->toThrow(ValidationException::class);
});

it('rate limits reports per user', function () {
    $user = User::factory()->candidate()->create();
    foreach (range(1, ReportJob::PER_HOUR) as $i) {
        app(ReportJob::class)->handle($user, savableJob(), JobReportReason::SCAM, null);
    }

    expect(fn () => app(ReportJob::class)->handle($user, savableJob(), JobReportReason::SCAM, null))
        ->toThrow(ValidationException::class);
});

it('lets a moderator resolve or dismiss a report, once', function () {
    $moderator = User::factory()->admin()->create()->assignRole('moderator');
    $report = app(ReportJob::class)->handle(User::factory()->candidate()->create(), savableJob(), JobReportReason::SCAM, null);

    app(ResolveJobReport::class)->dismiss($report, $moderator);
    expect($report->fresh()->status)->toBe(JobReportStatus::DISMISSED)
        ->and($report->fresh()->handled_by)->toBe($moderator->id);

    expect(fn () => app(ResolveJobReport::class)->resolve($report->fresh(), $moderator))
        ->toThrow(ValidationException::class);
});

it('keeps non-moderators from closing reports and from the admin queue', function () {
    $report = app(ReportJob::class)->handle(User::factory()->candidate()->create(), savableJob(), JobReportReason::SCAM, null);
    $employer = User::factory()->employer()->create();

    expect(fn () => app(ResolveJobReport::class)->resolve($report, $employer))->toThrow(AuthorizationException::class);
    $this->actingAs($employer)->get('/admin/job-reports')->assertForbidden();
    $this->actingAs(User::factory()->admin()->create()->assignRole('moderator'))->get('/admin/job-reports')->assertOk()->assertSee(__('Job reports'));
});

it('lists saved jobs with a fixed number of queries', function () {
    $candidate = User::factory()->candidate()->create();
    $count = function () use ($candidate): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($candidate)->get('/candidate/saved-jobs')->assertOk();

        return count(DB::getQueryLog());
    };

    $save = fn () => (new SavedJob)->forceFill(['user_id' => $candidate->id, 'job_id' => savableJob(['company_id' => Company::factory()->create()->id])->id])->save();
    $save();
    $save();
    $few = $count();
    foreach (range(1, 6) as $i) {
        $save();
    }

    expect($count())->toBe($few);
});
