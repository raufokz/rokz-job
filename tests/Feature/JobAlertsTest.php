<?php

use App\Actions\Account\SetEmailPreference;
use App\Actions\Alert\SaveJobAlert;
use App\Actions\Alert\SendDueJobAlerts;
use App\Enums\AlertFrequency;
use App\Enums\EmailPreference;
use App\Enums\RemoteType;
use App\Livewire\Auth\Login;
use App\Livewire\Candidate\JobAlerts;
use App\Models\Application;
use App\Models\City;
use App\Models\Company;
use App\Models\Job;
use App\Models\JobAlert;
use App\Models\Resume;
use App\Models\User;
use App\Notifications\ApplicationSent;
use App\Notifications\JobAlertDigest;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    // Wednesday, 7am in Pakistan: an hour before the emails go out.
    Carbon::setTestNow(Carbon::parse('2026-12-23 07:00', 'Asia/Karachi')->utc());

    $this->sana = User::factory()->candidate()->create();
    $this->lahore = City::factory()->create(['name' => 'Lahore', 'slug' => 'lahore']);
    $this->alert = fn (array $input = [], ?User $user = null) => app(SaveJobAlert::class)
        ->handle($user ?? $this->sana, null, ['frequency' => 'daily', 'city_id' => $this->lahore->id, ...$input]);
    $this->post = fn (array $with = []) => Job::factory()->approved()->create(['city_id' => $this->lahore->id, ...$with]);
    $this->send = function () {
        $this->travel(1)->seconds();

        return app(SendDueJobAlerts::class)->handle();
    };
    $this->sent = fn () => Notification::sent($this->sana, JobAlertDigest::class);
});

afterEach(fn () => Carbon::setTestNow());

it('adds an alert from a search and says what could not be kept', function () {
    $this->get('/jobs?city=lahore&q=accountant')->assertSee(route('candidate.alerts', ['q' => 'accountant', 'city' => 'lahore']));
    $this->get('/jobs')->assertDontSee('Email me jobs like this');
    $this->get('/jobs?verified=1')->assertDontSee('Email me jobs like this');

    Livewire::actingAs($this->sana)->withQueryParams(['city' => 'lahore', 'q' => 'accountant', 'mode' => 'remote', 'posted' => '7d'])
        ->test(JobAlerts::class)
        ->assertSet('open', true)->assertSet('form.city_id', (string) $this->lahore->id)
        ->assertSee('cannot be part of an alert')
        ->set('form.frequency', 'weekly')
        ->call('save')->assertHasNoErrors()->assertSet('open', false)
        ->assertSee('Alert saved')->assertSee('accountant, Lahore, Remote');

    $alert = $this->sana->jobAlerts()->sole();
    expect($alert->frequency)->toBe(AlertFrequency::WEEKLY)->and($alert->filters()->mode)->toBe(RemoteType::REMOTE);

    $this->actingAs(User::factory()->employer()->create())->get('/jobs?city=lahore')->assertDontSee('Email me jobs like this');
});

it('brings a guest back to the filled-in form after login', function () {
    $url = route('candidate.alerts', ['city' => 'lahore']);

    $this->get($url)->assertRedirect(route('login'));
    Livewire::test(Login::class)->set('email', $this->sana->email)->set('password', 'password')->call('login')->assertRedirect($url);
    $this->get($url)->assertOk()->assertSee('New alert');
});

it('refuses an empty, repeated or invalid alert, and one over the limit', function () {
    $errors = function (array $input): array {
        try {
            app(SaveJobAlert::class)->handle($this->sana, null, ['frequency' => 'daily', ...$input]);
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }

        return [];
    };

    expect($errors([]))->toBe(['form.keywords'])
        ->and($errors(['keywords' => '   ']))->toBe(['form.keywords'])
        ->and($errors(['city_id' => 999999]))->toBe(['form.city_id'])
        ->and($errors(['keywords' => 'x', 'salary_min' => 'lots']))->toBe(['form.salary_min'])
        ->and($errors(['keywords' => 'x', 'frequency' => 'hourly']))->toBe(['form.frequency'])
        ->and($errors(['city_id' => $this->lahore->id]))->toBe([])
        ->and($errors(['city_id' => (string) $this->lahore->id, 'frequency' => 'weekly']))->toBe(['form.keywords']);

    config(['rokz.alerts.max_per_candidate' => 1]);
    expect($errors(['keywords' => 'driver']))->toBe(['form.keywords']);
    Livewire::actingAs($this->sana)->test(JobAlerts::class)->assertSee('the most you can keep')->assertDontSee('Add an alert');
});

it('changes, pauses, resumes and deletes', function () {
    $alert = ($this->alert)();
    ($this->post)();

    Livewire::actingAs($this->sana)->test(JobAlerts::class)
        ->assertSee('See 1 job open now')
        ->call('edit', $alert->id)->assertSet('form.city_id', (string) $this->lahore->id)
        ->set('form.salary_min', 'abc')->assertHasErrors('form.salary_min')
        ->set('form.salary_min', '50000')->assertHasNoErrors()
        ->call('save')->assertSee('Lahore, From PKR 50,000 a month')
        ->call('setActive', $alert->id, false)->assertSee('Paused')
        ->call('setActive', $alert->id, true)->assertDontSee('Paused')
        ->call('askDelete', $alert->id)->assertSee('You will stop getting emails about new jobs for')
        ->call('delete')->assertSee('No job alerts yet');

    expect($this->sana->jobAlerts()->count())->toBe(0);
});

it('never touches another candidate alert, and refuses employers', function () {
    $other = User::factory()->candidate()->create();
    $theirs = ($this->alert)([], $other);
    $page = fn () => Livewire::actingAs($this->sana)->test(JobAlerts::class);

    $page()->assertDontSee('Lahore');
    expect(fn () => $page()->call('edit', $theirs->id))->toThrow(ModelNotFoundException::class)
        ->and(fn () => $page()->call('setActive', $theirs->id, false))->toThrow(ModelNotFoundException::class)
        ->and(fn () => $page()->call('askDelete', $theirs->id)->call('delete'))->toThrow(ModelNotFoundException::class)
        ->and(fn () => app(SaveJobAlert::class)->handle($this->sana, $theirs->id, ['keywords' => 'x', 'frequency' => 'daily']))->toThrow(ModelNotFoundException::class)
        ->and(fn () => ($this->alert)([], User::factory()->employer()->create()))->toThrow(AuthorizationException::class)
        ->and($theirs->fresh()->is_active)->toBeTrue();
});

it('emails only new, matching jobs, once, however often it runs', function () {
    ($this->post)(['title' => 'Old job', 'published_at' => now()->subDay()]);
    ($this->alert)();
    $this->travel(30)->minutes();
    ($this->post)(['title' => 'New job']);
    Job::factory()->approved()->create(['title' => 'Elsewhere']);
    Job::factory()->create(['title' => 'Draft', 'city_id' => $this->lahore->id]);
    $this->travel(30)->minutes();

    ($this->send)();
    ($this->send)();

    expect(($this->sent)())->toHaveCount(1);
    $groups = ($this->sent)()->first()->groups;
    expect($groups)->toHaveCount(1)
        ->and($groups[0]['name'])->toBe('Lahore')
        ->and(array_column($groups[0]['jobs'], 'title'))->toBe(['New job']);

    // Next day: nothing new, so no email. The day after: one new job, one email.
    $this->travel(1)->days();
    ($this->send)();
    expect(($this->sent)())->toHaveCount(1);
    ($this->post)(['title' => 'Later job']);
    $this->travel(1)->days();
    ($this->send)();
    expect(($this->sent)())->toHaveCount(2)
        ->and(array_column(($this->sent)()->last()->groups[0]['jobs'], 'title'))->toBe(['Later job']);
});

it('neither misses nor repeats a job that goes live in the second of a check', function () {
    ($this->alert)();
    $this->travel(1)->hours();
    ($this->post)(['title' => 'Same second']);
    app(SendDueJobAlerts::class)->handle();
    expect(($this->sent)())->toHaveCount(0);

    $this->travel(1)->days();
    ($this->send)();
    $this->travel(1)->days();
    ($this->send)();
    expect(($this->sent)())->toHaveCount(1);
});

it('puts every alert in one email and lists a job only once', function () {
    config(['rokz.alerts.jobs_per_alert' => 2]);
    ($this->alert)();
    ($this->alert)(['is_remote' => true]);
    $this->travel(10)->minutes();
    ($this->post)(['title' => 'Remote job', 'remote_type' => RemoteType::REMOTE]);
    ($this->send)();
    expect(($this->sent)())->toHaveCount(1)->and(($this->sent)()->first()->groups)->toHaveCount(1);

    $this->travel(1)->days();
    foreach (range(1, 3) as $i) {
        ($this->post)();
    }
    $this->travel(1)->minutes();
    ($this->send)();
    $group = ($this->sent)()->last()->groups[0];
    expect($group['total'])->toBe(3)->and($group['jobs'])->toHaveCount(2);
});

it('leaves out blocked companies and jobs already applied to', function () {
    ($this->alert)();
    $this->travel(10)->minutes();
    $blocked = Company::factory()->create();
    ($this->post)(['company_id' => $blocked->id]);
    DB::table('candidate_blocked_companies')->insert(['user_id' => $this->sana->id, 'company_id' => $blocked->id, 'created_at' => now()]);
    $applied = ($this->post)();
    Application::factory()->create(['user_id' => $this->sana->id, 'job_id' => $applied->id, 'company_id' => $applied->company_id,
        'resume_id' => Resume::factory()->create(['user_id' => $this->sana->id])->id]);

    ($this->send)();
    Notification::assertNothingSent();
});

it('sends weekly alerts on Monday, and makes up a missed Monday', function () {
    ($this->alert)(['frequency' => 'weekly']);
    $this->travel(1)->minutes();
    ($this->post)();
    foreach ([0, 1, 2, 3, 4] as $day) { // Wednesday to Sunday
        ($this->send)();
        $this->travel(1)->days();
    }
    expect(($this->sent)())->toHaveCount(0);
    ($this->send)(); // Monday
    expect(($this->sent)())->toHaveCount(1);

    $this->travel(5)->days(); // Saturday
    ($this->post)();
    $this->travel(3)->days(); // Tuesday: Monday's run never happened
    ($this->send)();
    expect(($this->sent)())->toHaveCount(2);
});

it('sends nothing to someone who cannot or does not want to be emailed', function (Closure $change) {
    $alert = ($this->alert)();
    $this->travel(10)->minutes();
    ($this->post)();
    $change($this->sana, $alert);

    expect(($this->send)())->toBe(0);
    Notification::assertNothingSent();
})->with([
    'paused' => [fn (User $u, JobAlert $a) => $a->update(['is_active' => false])],
    'unverified' => [fn (User $u) => $u->forceFill(['email_verified_at' => null])->save()],
    'unsubscribed' => [fn (User $u) => app(SetEmailPreference::class)->handle($u, EmailPreference::JOB_ALERTS, false)],
    'bounced' => [fn (User $u) => DB::table('email_suppressions')->insert(['email' => $u->email, 'reason' => 'bounce'])],
    'deleted' => [fn (User $u) => $u->delete()],
]);

it('does not turn an alert into every job when its only filter is gone', function () {
    $alert = ($this->alert)();
    $this->travel(10)->minutes();
    Job::factory()->approved()->create();
    DB::table('job_alerts')->where('id', $alert->id)->update(['city_id' => null]);

    ($this->send)();
    Notification::assertNothingSent();
});

it('unsubscribes from the link without a login, and only by POST', function () {
    ($this->alert)();
    $url = URL::signedRoute('unsubscribe.job-alerts', ['user' => $this->sana->id]);

    $this->get($url)->assertOk()->assertSee('Stop job alert emails?')->assertHeader('X-Robots-Tag');
    expect($this->sana->wantsEmail(EmailPreference::JOB_ALERTS))->toBeTrue();

    $this->post($url, ['List-Unsubscribe' => 'One-Click'])->assertOk()->assertSee('Job alert emails are off');
    $this->post($url)->assertOk();
    expect($this->sana->wantsEmail(EmailPreference::JOB_ALERTS))->toBeFalse()
        ->and($this->sana->notificationPreferences()->count())->toBe(1)
        ->and($this->sana->jobAlerts()->sole()->is_active)->toBeTrue();

    $other = User::factory()->candidate()->create();
    $this->post(route('unsubscribe.job-alerts', $other->id))->assertForbidden();
    $this->post(str_replace("/{$this->sana->id}?", "/{$other->id}?", $url))->assertForbidden();
    expect($other->wantsEmail(EmailPreference::JOB_ALERTS))->toBeTrue();

    Livewire::actingAs($this->sana)->test(JobAlerts::class)->assertSee('Job alert emails are off')
        ->call('turnOnEmails')->assertDontSee('You unsubscribed');
    expect($this->sana->wantsEmail(EmailPreference::JOB_ALERTS))->toBeTrue();
});

it('sends an email with one-click unsubscribe where a job title cannot plant a link', function () {
    $evil = '[Claim offer](https://evil.example)';
    $mail = (new JobAlertDigest([['name' => $evil, 'total' => 5, 'url' => url('/jobs'), 'jobs' => [
        ['title' => $evil.'<b>x</b>', 'details' => $evil, 'url' => url('/jobs/a')],
    ]]]))->toMail($this->sana);
    $html = (string) $mail->render();

    expect($html)->not->toContain('href="https://evil.example"')->not->toContain('<b>x</b>')
        ->toContain('Claim offer')->toContain('See all 5 new jobs')->toContain('href="'.url('/jobs/a').'"');

    config(['mail.default' => 'array']);
    Notification::swap(new ChannelManager(app()));
    $this->sana->notifyNow(new JobAlertDigest([['name' => 'Lahore', 'total' => 1, 'url' => url('/jobs'), 'jobs' => [['title' => 'T', 'details' => 'D', 'url' => url('/jobs/a')]]]]));
    $headers = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage()->getHeaders();
    expect($headers->get('List-Unsubscribe-Post')->getBodyAsString())->toBe('List-Unsubscribe=One-Click');
    $this->post(trim($headers->get('List-Unsubscribe')->getBody(), '<>'))->assertOk();
    expect($this->sana->wantsEmail(EmailPreference::JOB_ALERTS))->toBeFalse();
});

it('keeps employer text from planting a link in the other emails too', function () {
    $job = ($this->post)(['title' => '[Claim offer](https://evil.example)']);
    $application = Application::factory()->create(['user_id' => $this->sana->id, 'job_id' => $job->id, 'company_id' => $job->company_id,
        'resume_id' => Resume::factory()->create(['user_id' => $this->sana->id])->id]);

    expect((string) (new ApplicationSent($application))->toMail($this->sana)->render())
        ->toContain('Claim offer')->not->toContain('href="https://evil.example"');
});

it('lists alerts in the same number of queries however many there are', function () {
    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::actingAs($this->sana->fresh())->test(JobAlerts::class)->assertOk();

        return count(DB::getQueryLog());
    };
    ($this->alert)(['keywords' => 'accountant', 'salary_min' => 1000]);
    $queries();
    $one = $queries();
    foreach (['driver', 'nurse', 'teacher'] as $word) {
        ($this->alert)(['keywords' => $word]);
    }

    expect($queries())->toBe($one);
});
