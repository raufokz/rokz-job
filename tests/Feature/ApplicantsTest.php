<?php

use App\Actions\Application\AddApplicationNote;
use App\Actions\Application\ChangeApplicationStatus;
use App\Actions\Application\WithdrawApplication;
use App\Enums\ApplicationStatus;
use App\Livewire\Candidate\ApplicationDetail;
use App\Livewire\Employer\ApplicantDetail;
use App\Livewire\Employer\Applicants;
use App\Models\Application;
use App\Models\ApplicationNote;
use App\Models\Company;
use App\Models\Job;
use App\Models\Resume;
use App\Models\User;
use App\Notifications\ApplicationStatusChanged;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->company = Company::factory()->create();
    $this->owner = User::find($this->company->owner_id);
    $this->job = Job::factory()->approved()->create(['company_id' => $this->company->id, 'title' => 'Accounts Officer']);
    $this->candidate = User::factory()->candidate()->create(['name' => 'Sana Khan']);
    $this->apply = fn (array $with = []) => Application::factory()->create([
        'job_id' => $this->job->id,
        'resume_id' => Resume::factory()->create(['user_id' => $this->candidate->id, 'file_path' => '1/a.pdf'])->id,
        ...$with,
    ]);
    $this->staff = function (string $role) {
        $user = User::factory()->employer()->create();
        $this->company->users()->attach($user->id, ['role' => $role, 'joined_at' => now()]);

        return $user;
    };
});

it('lists only this company applicants, by stage and job', function () {
    ($this->apply)();
    $other = Job::factory()->approved()->create(['company_id' => $this->company->id, 'title' => 'Store Manager']);
    $bilal = User::factory()->candidate()->create(['name' => 'Bilal Ahmed']);
    Application::factory()->create(['job_id' => $other->id, 'status' => ApplicationStatus::SHORTLISTED,
        'resume_id' => Resume::factory()->create(['user_id' => $bilal->id])->id]);
    $stranger = User::factory()->candidate()->create(['name' => 'Not Ours']);
    $foreign = Application::factory()->create(['resume_id' => Resume::factory()->create(['user_id' => $stranger->id])->id]);

    Livewire::actingAs($this->owner)->test(Applicants::class)
        ->assertSee('Sana Khan')->assertSee('Bilal Ahmed')->assertDontSee('Not Ours')
        ->set('filter', 'new')->assertSee('Sana Khan')->assertDontSee('Bilal Ahmed')
        ->set('filter', 'all')->set('job', (string) $other->id)->assertSee('Bilal Ahmed')->assertDontSee('Sana Khan')
        ->set('job', (string) $foreign->job_id)->assertSee('Nobody here')->assertDontSee('Not Ours')
        ->call('clear')->assertSee('Sana Khan');
});

it('never opens or changes another company application', function () {
    $foreign = Application::factory()->create();

    $this->actingAs($this->owner)->get(route('employer.applicants.show', $foreign->id))->assertNotFound();
    expect(fn () => app(ChangeApplicationStatus::class)->moveTo($foreign, ApplicationStatus::SHORTLISTED, $this->owner))->toThrow(AuthorizationException::class)
        ->and(fn () => app(ChangeApplicationStatus::class)->reject($foreign, ['reason' => 'skills'], $this->owner))->toThrow(AuthorizationException::class)
        ->and(fn () => app(AddApplicationNote::class)->handle($foreign, 'Hi', $this->owner))->toThrow(AuthorizationException::class);
    expect(Application::withoutGlobalScopes()->find($foreign->id)->status)->toBe(ApplicationStatus::APPLIED)
        ->and(ApplicationNote::query()->count())->toBe(0);
});

it('marks an application seen once, on the first opening', function () {
    $application = ($this->apply)();

    $this->actingAs($this->owner)->get(route('employer.applicants.show', $application->id))->assertOk()->assertSee('Sana Khan');
    $this->get(route('employer.applicants.show', $application->id))->assertOk();

    $application->refresh();
    expect($application->status)->toBe(ApplicationStatus::VIEWED)
        ->and($application->viewed_at)->not->toBeNull()
        ->and($application->statusHistories()->where('to_status', 'viewed')->count())->toBe(1);
    Notification::assertNothingSent();
});

it('leaves a withdrawn application withdrawn when opened, and closed to changes', function () {
    $application = ($this->apply)();
    app(WithdrawApplication::class)->handle($application, $this->candidate);

    Livewire::actingAs($this->owner)->test(ApplicantDetail::class, ['application' => $application->id])
        ->assertSee('The candidate withdrew this application')
        ->assertDontSee('Update stage')
        ->set('stage', 'shortlisted')->call('move')->assertHasErrors('stage');
    expect($application->fresh()->status)->toBe(ApplicationStatus::WITHDRAWN);
});

it('moves an applicant along and emails them each time', function () {
    $application = ($this->apply)();

    Livewire::actingAs($this->owner)->test(ApplicantDetail::class, ['application' => $application->id])
        ->call('move')->assertHasErrors('stage')
        ->set('stage', 'withdrawn')->call('move')->assertHasErrors('stage')
        ->set('stage', 'shortlisted')->call('move')->assertHasNoErrors()->assertSee('The candidate will get an email');

    expect($application->fresh()->status)->toBe(ApplicationStatus::SHORTLISTED)
        ->and($application->statusHistories()->latest('id')->first()->changed_by)->toBe($this->owner->id);
    Notification::assertSentToTimes($this->candidate, ApplicationStatusChanged::class, 1);

    expect(fn () => app(ChangeApplicationStatus::class)->moveTo($application->fresh(), ApplicationStatus::SHORTLISTED, $this->owner))
        ->toThrow(ValidationException::class, 'already at this stage');
});

it('rejects with a reason the candidate can read, but keeps the message out of the email', function () {
    $application = ($this->apply)();

    Livewire::actingAs($this->owner)->test(ApplicantDetail::class, ['application' => $application->id])
        ->call('reject')->assertHasErrors('reason')
        ->set('reason', 'other')->call('reject')->assertHasErrors('message')
        ->set('message', 'Visit http://bad.example')->call('reject')->assertHasNoErrors();

    Notification::assertSentTo($this->candidate, ApplicationStatusChanged::class, function ($n) {
        $mail = $n->toMail($this->candidate);

        return $n->status === ApplicationStatus::REJECTED && ! str_contains(implode(' ', [$mail->subject, ...$mail->introLines, ...$mail->outroLines]), 'bad.example');
    });
    Livewire::actingAs($this->candidate)->test(ApplicationDetail::class, ['application' => $application->id])
        ->assertSee('Not selected')->assertSee('Visit http://bad.example')->assertDontSee('Withdraw application');

    // Reopening clears the old reason.
    $this->actingAs($this->owner);
    app(ChangeApplicationStatus::class)->moveTo($application->fresh(), ApplicationStatus::SCREENING, $this->owner);
    expect($application->fresh()->rejection_message)->toBeNull()->and($application->fresh()->rejection_reason_code)->toBeNull();
});

it('lets a recruiter manage and an interviewer only read', function () {
    $application = ($this->apply)();
    app(AddApplicationNote::class)->handle($application, 'Strong on tax <b>law</b>', ($this->staff)('recruiter'));
    $interviewer = ($this->staff)('interviewer');

    Livewire::actingAs($interviewer)->test(ApplicantDetail::class, ['application' => $application->id])
        ->assertSee('Strong on tax')->assertDontSeeHtml('<b>law</b>')
        ->assertDontSee('Update stage')->assertDontSee('Save note')
        ->set('stage', 'hired')->call('move')->assertForbidden();
    expect($application->fresh()->status)->toBe(ApplicationStatus::VIEWED);
});

it('adds team notes the candidate never sees', function () {
    $application = ($this->apply)();

    Livewire::actingAs($this->owner)->test(ApplicantDetail::class, ['application' => $application->id])
        ->call('addNote')->assertHasErrors('note')
        ->set('note', 'Ask about notice period')->call('addNote')->assertHasNoErrors()->assertSee('Ask about notice period');

    $this->actingAs($this->candidate)->get(route('candidate.applications.show', $application->id))->assertOk()->assertDontSee('notice period');
});

it('opens the CV through the signed link, unless the candidate blocked the company', function () {
    $application = ($this->apply)();

    Livewire::actingAs($this->owner)->test(ApplicantDetail::class, ['application' => $application->id])
        ->assertSee('Open the CV')->call('download')
        ->assertRedirectContains('/cv/'.$application->resume_id.'/download?application='.$application->id.'&expires=');

    DB::table('candidate_blocked_companies')->insert(['user_id' => $this->candidate->id, 'company_id' => $this->company->id, 'created_at' => now()]);
    Livewire::actingAs($this->owner)->test(ApplicantDetail::class, ['application' => $application->id])
        ->assertSee('This CV is not available')->call('download')->assertForbidden();
});

it('shows empty states for no applicants and no company', function () {
    Livewire::actingAs($this->owner)->test(Applicants::class)->assertSee('No applicants yet');
    Livewire::actingAs(User::factory()->employer()->create())->test(Applicants::class)->assertSee('No company linked');
});

it('links from the jobs list and dashboard', function () {
    ($this->apply)();
    $this->actingAs($this->owner)->get('/employer/jobs')->assertSee(route('employer.applicants', ['job' => $this->job->id]));
    $this->get('/employer/dashboard')->assertSee('See applicants');
});

it('runs a fixed number of queries for the list', function () {
    $count = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::actingAs($this->owner->fresh())->test(Applicants::class);

        return count(DB::getQueryLog());
    };
    ($this->apply)();
    $count(); // The first run also fills the permission cache.
    $one = $count();
    foreach (range(1, 4) as $i) {
        Application::factory()->create(['job_id' => $this->job->id]);
    }
    expect($count())->toBe($one);
});
