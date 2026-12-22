<?php

use App\Actions\Application\SubmitApplication;
use App\Actions\Application\WithdrawApplication;
use App\Enums\ApplicationStatus;
use App\Enums\ApplyMethod;
use App\Enums\JobStatus;
use App\Livewire\Auth\RegisterCandidate;
use App\Livewire\Candidate\ApplicationDetail;
use App\Livewire\Candidate\Applications;
use App\Livewire\Public\ApplyToJob;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\Company;
use App\Models\Job;
use App\Models\Resume;
use App\Models\User;
use App\Notifications\ApplicationReceived;
use App\Notifications\ApplicationSent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->candidate = User::factory()->candidate()->create();
    $this->cv = Resume::factory()->create(['user_id' => $this->candidate->id, 'title' => 'Main CV', 'is_default' => true, 'file_path' => '1/a.pdf']);
    $this->job = Job::factory()->approved()->create(['title' => 'Accounts Officer']);
    $this->submit = fn (?User $who = null, ?Job $job = null, array $with = []) => app(SubmitApplication::class)
        ->handle($who ?? $this->candidate, ($job ?? $this->job)->id, ['resume_id' => $this->cv->id, ...$with]);
});

it('applies in two taps with the default CV and tells both sides', function () {
    $recruiter = User::factory()->employer()->create();
    $interviewer = User::factory()->employer()->create();
    $this->job->company->users()->attach($recruiter->id, ['role' => 'recruiter', 'joined_at' => now()]);
    $this->job->company->users()->attach($interviewer->id, ['role' => 'interviewer', 'joined_at' => now()]);

    Livewire::actingAs($this->candidate)->test(ApplyToJob::class, ['job' => $this->job])
        ->assertSet('resume_id', $this->cv->id)
        ->assertSee('Apply now')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('Application sent')
        ->assertSee('View application');

    $application = $this->candidate->applications()->sole();
    expect($application->status)->toBe(ApplicationStatus::APPLIED)
        ->and($application->company_id)->toBe($this->job->company_id)
        ->and($application->resume_id)->toBe($this->cv->id)
        ->and($application->statusHistories()->pluck('to_status')->all())->toBe(['applied'])
        ->and($this->job->fresh()->applications_count)->toBe(1);

    Notification::assertSentTo($this->candidate, ApplicationSent::class);
    Notification::assertSentTo([User::find($this->job->company->owner_id), $recruiter], ApplicationReceived::class);
    Notification::assertNotSentTo($interviewer, ApplicationReceived::class);
});

it('builds both emails with the right links', function () {
    $application = ($this->submit)();

    expect((new ApplicationSent($application->fresh()))->toMail($this->candidate)->actionUrl)->toBe(route('candidate.applications.show', $application->id));
    $mail = (new ApplicationReceived($application->fresh()))->toMail($this->candidate);
    expect($mail->subject)->toContain('Accounts Officer')->and($mail->attachments)->toBe([]);
});

it('takes one application per job, even after withdrawing', function () {
    $application = ($this->submit)();
    app(WithdrawApplication::class)->handle($application, $this->candidate);

    expect(fn () => ($this->submit)())->toThrow(ValidationException::class, 'already applied');
    expect(Application::query()->count())->toBe(1)
        ->and($this->job->fresh()->applications_count)->toBe(1);
});

it('refuses jobs that do not take applications on ROKZ', function (array $job) {
    $this->job->forceFill($job)->save();

    expect(fn () => ($this->submit)())->toThrow(ValidationException::class);
    expect(Application::query()->count())->toBe(0);
})->with([
    'closed' => [['status' => JobStatus::CLOSED]],
    'expired' => [['expires_at' => '2020-01-01 00:00:00']],
    'external' => [['apply_method' => ApplyMethod::EXTERNAL_URL]],
]);

it('refuses a government job, which applies at the source', function () {
    $this->job->company->forceFill(['is_government' => true])->save();

    ($this->submit)();
})->throws(ValidationException::class);

it('refuses a CV that is not theirs, deleted or without a file', function () {
    $theirs = Resume::factory()->create(['file_path' => '2/b.pdf']);
    $noFile = Resume::factory()->create(['user_id' => $this->candidate->id]);
    $deleted = Resume::factory()->create(['user_id' => $this->candidate->id, 'file_path' => '1/c.pdf', 'deleted_at' => now()]);

    foreach ([$theirs, $noFile, $deleted] as $cv) {
        expect(fn () => ($this->submit)(with: ['resume_id' => $cv->id]))->toThrow(ValidationException::class);
    }
    expect(Application::query()->count())->toBe(0);
});

it('lets only candidates with a verified email apply', function () {
    $this->candidate->forceFill(['email_verified_at' => null])->save();
    expect(fn () => ($this->submit)())->toThrow(ValidationException::class, 'Verify your email');

    ($this->submit)(User::factory()->employer()->create());
})->throws(AuthorizationException::class);

it('asks to unblock a company before applying to it', function () {
    DB::table('candidate_blocked_companies')->insert(['user_id' => $this->candidate->id, 'company_id' => $this->job->company_id, 'created_at' => now()]);

    Livewire::actingAs($this->candidate)->test(ApplyToJob::class, ['job' => $this->job])->assertSee('You blocked this company');
    ($this->submit)();
})->throws(ValidationException::class, 'You blocked this company');

it('limits applications an hour and a day, counting only accepted ones', function (string $window) {
    config(["rokz.applications.{$window}" => 2]);

    ($this->submit)();
    try {
        ($this->submit)(); // refused: a duplicate costs no attempt
    } catch (ValidationException) {
    }
    ($this->submit)(job: Job::factory()->approved()->create());

    expect(fn () => ($this->submit)(job: Job::factory()->approved()->create()))->toThrow(ValidationException::class);
    expect(Application::query()->count())->toBe(2);
})->with(['per_hour', 'per_day']);

it('lets a candidate with no CV upload one inside the sheet and apply', function () {
    Storage::fake((string) config('rokz.cvs.disk'));
    $new = User::factory()->candidate()->create();

    Livewire::actingAs($new)->test(ApplyToJob::class, ['job' => $this->job])
        ->assertSee('Add a CV first')
        ->set('file', UploadedFile::fake()->createWithContent('New.pdf', "%PDF-1.4\n%%EOF\n"))
        ->assertHasNoErrors()
        ->assertSee('Send application')
        ->call('submit')
        ->assertHasNoErrors();

    expect($new->applications()->count())->toBe(1);
});

it('prefills the expected salary only in the same currency', function () {
    $this->candidate->candidateProfile()->updateOrCreate([], [])->forceFill(['expected_salary' => 90000, 'salary_currency' => 'USD'])->save();
    Livewire::actingAs($this->candidate->fresh())->test(ApplyToJob::class, ['job' => $this->job->fresh()])->assertSet('expected_salary', '');

    $this->candidate->candidateProfile()->update(['salary_currency' => 'PKR']);
    Livewire::actingAs($this->candidate->fresh())->test(ApplyToJob::class, ['job' => $this->job->fresh()])
        ->assertSet('expected_salary', '90000')
        ->set('expected_salary', '-5')->assertHasErrors('expected_salary');
});

it('brings a guest back to the open sheet after signing up and verifying', function () {
    $sheet = route('jobs.show', ['slug' => $this->job->slug, 'apply' => 1]);
    $this->get('/jobs/'.$this->job->slug)->assertSee(route('jobs.apply', $this->job->slug));
    $this->get(route('jobs.apply', $this->job->slug))->assertRedirect(route('login'));

    Livewire::test(RegisterCandidate::class)
        ->set(['name' => 'New Person', 'email' => 'new@example.com', 'password' => 'Str0ng-pass-word', 'password_confirmation' => 'Str0ng-pass-word', 'terms' => true])
        ->call('register')
        ->assertRedirect(route('jobs.apply', $this->job->slug));

    $user = User::query()->where('email', 'new@example.com')->firstOrFail();
    $this->actingAs($user)->get(route('jobs.apply', $this->job->slug))->assertRedirect($sheet);
    $this->get($sheet)->assertOk()->assertSee('Verify my email');
    $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]))
        ->assertRedirect($sheet);
});

it('shows the job page state for applicants and employers', function () {
    ($this->submit)();
    $this->actingAs($this->candidate)->get('/jobs/'.$this->job->slug)->assertSee('You applied for this job')->assertDontSee('Apply now');
    $this->actingAs(User::factory()->employer()->create())->get('/jobs/'.$this->job->slug)
        ->assertSee('Only candidate accounts can apply')->assertDontSee('Apply now');
});

it('lists only my applications, filtered by stage', function () {
    ($this->submit)();
    Application::factory()->create(['job_id' => Job::factory()->approved()->create(['title' => 'Not Mine'])]);
    Application::factory()->create(['resume_id' => $this->cv->id, 'status' => ApplicationStatus::REJECTED,
        'job_id' => Job::factory()->approved()->create(['title' => 'Closed One'])]);

    Livewire::actingAs($this->candidate)->test(Applications::class)
        ->assertSee('Accounts Officer')->assertSee('Closed One')->assertDontSee('Not Mine')
        ->call('filter', 'closed')->assertSee('Closed One')->assertDontSee('Accounts Officer')
        ->call('filter', 'offer')->assertSee('Nothing here')
        ->call('filter', 'nonsense')->assertSee('Accounts Officer');

    $this->actingAs($this->candidate)->get('/candidate/dashboard')->assertOk()->assertSee('Accounts Officer');
});

it('shows the timeline without the employer notes and withdraws', function () {
    $application = ($this->submit)(with: ['cover_letter_text' => "Line one\n<b>two</b>"]);
    ApplicationStatusHistory::create(['application_id' => $application->id, 'from_status' => 'applied', 'to_status' => 'viewed',
        'changed_by' => $this->job->company->owner_id, 'note' => 'Internal: too junior']);

    Livewire::actingAs($this->candidate)->test(ApplicationDetail::class, ['application' => $application->id])
        ->assertSeeInOrder(['Progress', 'Applied', 'Seen by employer'])
        ->assertDontSee('too junior')
        ->assertDontSeeHtml('<b>two</b>')
        ->assertSee('you cannot apply for this job again')
        ->call('withdraw')
        ->assertSee('Your application was withdrawn')
        ->assertDontSee('Withdraw application')
        ->call('withdraw')
        ->assertHasErrors('withdraw');

    expect($application->fresh()->status)->toBe(ApplicationStatus::WITHDRAWN)
        ->and($application->statusHistories()->where('to_status', 'withdrawn')->count())->toBe(1);
});

it('keeps an application visible after the job and company are gone', function () {
    $application = ($this->submit)();
    $company = $this->job->company;
    $this->job->delete();
    Company::query()->whereKey($company->id)->first()->delete();

    $this->actingAs($this->candidate)->get(route('candidate.applications.show', $application->id))
        ->assertOk()->assertSee('Accounts Officer')->assertSee($company->name)->assertSee('no longer open');
});

it('hides other candidates applications', function () {
    $theirs = Application::factory()->create();
    $this->actingAs($this->candidate)->get(route('candidate.applications.show', $theirs->id))->assertNotFound();
    expect(fn () => app(WithdrawApplication::class)->handle($theirs, $this->candidate))->toThrow(AuthorizationException::class);
});

it('runs a fixed number of queries for the list', function () {
    $count = function () {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::actingAs($this->candidate->fresh())->test(Applications::class);

        return count(DB::getQueryLog());
    };
    ($this->submit)();
    $one = $count();
    foreach (range(1, 4) as $i) {
        ($this->submit)(job: Job::factory()->approved()->create());
    }
    expect($count())->toBe($one);
});
