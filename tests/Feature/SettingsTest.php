<?php

use App\Actions\Account\ChangePassword;
use App\Actions\Account\RequestEmailChange;
use App\Actions\Account\SetEmailPreference;
use App\Enums\ApplicationStatus;
use App\Enums\CompanyTrustTier;
use App\Enums\EmailPreference;
use App\Livewire\Account\Settings;
use App\Livewire\Auth\Login;
use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use App\Notifications\ApplicationReceived;
use App\Notifications\ApplicationSent;
use App\Notifications\ApplicationStatusChanged;
use App\Notifications\ConfirmNewEmail;
use App\Notifications\EmailChangeNotice;
use App\Notifications\PasswordChanged;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->sana = User::factory()->candidate()->create(['email' => 'sana@example.com']);
    $this->settings = fn (?User $user = null) => Livewire::actingAs($user ?? $this->sana)->test(Settings::class);
    $this->ask = fn (string $email, ?User $user = null) => ($this->settings)($user)
        ->set('new_email', $email)->set('email_password', 'password')->call('changeEmail');
    // The link in the last confirmation email sent to $email.
    $this->link = function (string $email): string {
        $url = null;
        Notification::assertSentOnDemand(ConfirmNewEmail::class, function ($n, $channels, AnonymousNotifiable $to) use ($email, &$url) {
            if ($to->routes['mail'] === $email) {
                $url = $n->url;
            }

            return $url !== null;
        });

        return $url;
    };
    // A real signed-in session, read back from the session on every request (actingAs is not).
    // Returns what that session holds.
    $this->signIn = function (): array {
        $this->withSession([auth()->guard('web')->getName() => $this->sana->id]);
        foreach ([1, 2] as $visit) {
            auth()->forgetGuards();
            $this->get('/candidate/dashboard')->assertOk();
        }
        expect(session()->has('password_hash_web'))->toBeTrue();

        return session()->all();
    };
    $this->noticeSent = fn (string $to, bool $done) => Notification::assertSentOnDemand(EmailChangeNotice::class,
        fn ($n, $c, $who) => $who->routes['mail'] === $to && $n->done === $done);
});

it('saves the name and timezone, and shows dates in that timezone', function () {
    ($this->settings)()
        ->set('name', '')->assertHasErrors('name')
        ->set('timezone', 'Mars/Base')->assertHasErrors('timezone')
        ->set('name', ' Sana Khan ')->set('timezone', 'Asia/Dubai')->call('saveDetails')
        ->assertHasNoErrors()->assertSee('Saved.');

    $user = $this->sana->fresh();
    expect($user->name)->toBe('Sana Khan')->and($user->timezone)->toBe('Asia/Dubai')
        ->and($user->localTime(Carbon::parse('2026-01-01 21:00', 'UTC'))->toDateString())->toBe('2026-01-02')
        ->and(User::factory()->create()->fresh()->timezone)->toBe('Asia/Karachi');
});

it('changes the email only when the link in the new inbox is opened', function () {
    DB::table('password_reset_tokens')->insert(['email' => 'sana@example.com', 'token' => 'x', 'created_at' => now()]);

    ($this->ask)(' New@Example.com ')->assertHasNoErrors()->assertSee('Check your new inbox');
    expect($this->sana->fresh()->email)->toBe('sana@example.com');
    ($this->noticeSent)('sana@example.com', false);
    $url = ($this->link)('new@example.com');

    // A stranger who got the link by mistake cannot use it, and neither can a guest.
    $this->actingAs(User::factory()->candidate()->create())->get($url)->assertForbidden();
    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));

    $this->actingAs($this->sana->fresh())->get($url)->assertRedirect(route('candidate.settings'));
    $this->get(route('candidate.settings'))->assertSee('Your email was changed');
    $user = $this->sana->fresh();
    expect($user->email)->toBe('new@example.com')->and($user->pending_email)->toBeNull()->and($user->hasVerifiedEmail())->toBeTrue()
        ->and(DB::table('password_reset_tokens')->count())->toBe(0);
    ($this->noticeSent)('sana@example.com', true);

    $this->actingAs($user)->get($url)->assertRedirect();
    $this->get(route('candidate.settings'))->assertSee('That link no longer works');
});

it('refuses a link that expired, was replaced, was cancelled, or whose address was taken', function () {
    $open = fn (string $url) => $this->actingAs($this->sana->fresh())->get($url);

    ($this->ask)('one@example.com');
    $first = ($this->link)('one@example.com');
    ($this->ask)('two@example.com');
    $second = ($this->link)('two@example.com');
    $open($first)->assertSessionHas('email-change', 'failed');

    User::factory()->create(['email' => 'two@example.com']);
    $open($second)->assertSessionHas('email-change', 'failed');
    expect($this->sana->fresh()->pending_email)->toBeNull();

    ($this->ask)('three@example.com');
    $third = ($this->link)('three@example.com');
    ($this->settings)($this->sana->fresh())->call('cancelEmailChange')->assertSee('The change was cancelled');
    $open($third)->assertSessionHas('email-change', 'failed');

    $this->travel(61)->minutes();
    $open($third)->assertForbidden();
    expect($this->sana->fresh()->email)->toBe('sana@example.com');
});

it('checks the new email and the password before sending anything', function () {
    User::factory()->create(['email' => 'taken@example.com'])->delete();
    ($this->ask)('sana@example.com')->assertHasErrors('new_email')->assertSee('This is already your email');
    ($this->ask)('taken@example.com')->assertHasErrors('new_email');
    ($this->ask)('nope')->assertHasErrors('new_email');
    ($this->settings)()->set('new_email', 'a@example.com')->set('email_password', 'wrong')->call('changeEmail')->assertHasErrors('email_password');
    ($this->ask)('x@mailinator.com')->assertHasNoErrors();

    $owner = User::find(Company::factory()->create()->owner_id);
    ($this->ask)('x@mailinator.com', $owner)->assertHasErrors('new_email');
    expect($this->sana->fresh()->pending_email)->toBe('x@mailinator.com')->and($owner->fresh()->pending_email)->toBeNull();
});

it('limits confirmation links and password guesses', function () {
    foreach (range(1, 5) as $i) {
        ($this->ask)("a{$i}@example.com")->assertHasNoErrors();
    }
    ($this->ask)('a6@example.com')->assertHasErrors('new_email');

    foreach (range(1, 5) as $i) {
        ($this->settings)()->set('current_password', 'wrong')->set('password', 'brand-new-1')->set('password_confirmation', 'brand-new-1')->call('changePassword')->assertHasErrors('current_password');
    }
    ($this->settings)()->set('current_password', 'password')->set('password', 'brand-new-1')->set('password_confirmation', 'brand-new-1')->call('changePassword')->assertHasErrors('current_password');
    expect(Hash::check('password', $this->sana->fresh()->password))->toBeTrue();
});

it('takes the badge from a company verified by a work email its owner no longer uses', function () {
    $owner = User::factory()->employer()->create(['email' => 'boss@acme.pk']);
    $company = Company::factory()->create(['owner_id' => $owner->id, 'website' => 'https://acme.pk']);
    $company->forceFill(['trust_tier' => CompanyTrustTier::TIER_1, 'is_verified' => true, 'verification_method' => 'domain'])->save();

    ($this->ask)('boss@gmail.com', $owner);
    expect($company->fresh()->is_verified)->toBeTrue();
    $this->actingAs($owner->fresh())->get(($this->link)('boss@gmail.com'))->assertRedirect(route('employer.settings'));

    expect($company->fresh()->is_verified)->toBeFalse()->and($company->fresh()->trust_tier)->toBe(CompanyTrustTier::TIER_0);
});

it('changes the password and signs out other devices but not this one', function () {
    $remember = $this->sana->remember_token;
    DB::table('password_reset_tokens')->insert(['email' => $this->sana->email, 'token' => 'x', 'created_at' => now()]);
    $form = fn (string $new, string $again) => ($this->settings)()->set('current_password', 'password')
        ->set('password', $new)->set('password_confirmation', $again)->call('changePassword');

    $form('short', 'short')->assertHasErrors('password');
    $form('brand-new-1', 'other-new-1')->assertHasErrors('password');
    $form('password', 'password')->assertHasErrors('password');

    // Another device, signed in with the old password.
    $otherDevice = ($this->signIn)();

    $form('brand-new-1', 'brand-new-1')->assertHasNoErrors()->assertSet('password', '')->assertSee('Every other device was signed out');
    Notification::assertSentTo($this->sana, PasswordChanged::class);
    $user = $this->sana->fresh();
    expect(Hash::check('brand-new-1', $user->password))->toBeTrue()->and($user->remember_token)->not->toBe($remember)
        ->and(DB::table('password_reset_tokens')->count())->toBe(0);

    auth()->forgetGuards();
    session()->flush();
    $this->withSession($otherDevice)->get('/candidate/dashboard')->assertRedirect(route('login'));

    Livewire::test(Login::class)->set('email', $user->email)->set('password', 'brand-new-1')->call('login')->assertHasNoErrors();
});

it('keeps this device signed in after a password change', function () {
    ($this->signIn)();
    // The hash the session holds is refreshed by the same request that changes the password.
    Route::middleware('web')->get('/_test/change', function () {
        app(ChangePassword::class)->handle(auth()->user(), 'password', 'brand-new-1');

        return 'ok';
    });
    $this->get('/_test/change')->assertOk();
    auth()->forgetGuards();
    $this->get(route('candidate.settings'))->assertOk();
});

it('turns emails off and on, and the emails obey', function () {
    $company = Company::factory()->create();
    $owner = User::find($company->owner_id);
    $application = Application::factory()->create(['user_id' => $this->sana->id, 'company_id' => $company->id]);

    ($this->settings)()->assertSee('Job alerts')->assertDontSee('New applicants')
        ->set('emails.application_updates', false)->assertSee('emails are off');
    ($this->settings)($owner)->assertSee('New applicants')->assertDontSee('Job alerts')->set('emails.new_applicants', false);

    expect((new ApplicationSent($application))->via($this->sana))->toBe([])
        ->and((new ApplicationStatusChanged($application, ApplicationStatus::SHORTLISTED))->via($this->sana))->toBe([])
        ->and((new ApplicationReceived($application))->via($owner))->toBe([])
        ->and($this->sana->wantsEmail(EmailPreference::JOB_ALERTS))->toBeTrue()
        ->and((new PasswordChanged)->via($this->sana))->toBe(['mail']);

    ($this->settings)()->assertSet('emails.application_updates', false)->set('emails.application_updates', true);
    expect((new ApplicationSent($application))->via($this->sana))->toBe(['mail']);

    app(SetEmailPreference::class)->handle($this->sana, EmailPreference::JOB_ALERTS, false);
    ($this->settings)()->assertSet('emails.job_alerts', false);
});

it('refuses an email type that is not for this account', function (string $type) {
    ($this->settings)()->set('emails.'.$type, false)->assertStatus(404);
    expect($this->sana->notificationPreferences()->count())->toBe(0);
})->with(['new_applicants', 'made_up']);

it('never lets a pending email be mass assigned', function () {
    expect((new User(['pending_email' => 'x@example.com']))->pending_email)->toBeNull()
        ->and(RequestEmailChange::hash('a@example.com'))->not->toBe(RequestEmailChange::hash('b@example.com'));
});
