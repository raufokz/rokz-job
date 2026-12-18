<?php

use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\RegisterCandidate;
use App\Models\User;
use App\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(fn () => Notification::fake());

function registerCandidate(int $n)
{
    return Livewire::test(RegisterCandidate::class)
        ->set('name', "Candidate {$n}")
        ->set('email', "candidate{$n}@example.test")
        ->set('password', 'a-long-password')
        ->set('password_confirmation', 'a-long-password')
        ->set('terms', true)
        ->call('register');
}

it('allows 5 registrations per hour from one IP and refuses the 6th', function () {
    foreach (range(1, 5) as $n) {
        registerCandidate($n)->assertHasNoErrors();
        auth()->logout();
    }

    registerCandidate(6)->assertHasErrors('email');
    expect(User::where('email', 'candidate6@example.test')->exists())->toBeFalse();
});

it('locks login after 5 failed attempts in a minute', function () {
    $user = User::factory()->candidate()->create();

    foreach (range(1, 5) as $_) {
        Livewire::test(Login::class)->set('email', $user->email)->set('password', 'wrong')->call('login');
    }

    Livewire::test(Login::class)
        ->set('email', $user->email)->set('password', 'password')->call('login')
        ->assertHasErrors('email');
    $this->assertGuest();
});

it('refuses to sign in a suspended account', function () {
    $user = User::factory()->candidate()->suspended()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)->set('password', 'password')->call('login')
        ->assertHasErrors('email');
    $this->assertGuest();
});

it('signs out a suspended user on their next request', function () {
    $user = User::factory()->candidate()->suspended()->create();

    $this->actingAs($user)->get('/candidate/dashboard')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('answers the reset form the same way for known and unknown emails', function () {
    $user = User::factory()->candidate()->create();

    Livewire::test(ForgotPassword::class)->set('email', $user->email)->call('sendResetLink')
        ->assertHasNoErrors()->assertSet('sent', true);
    Livewire::test(ForgotPassword::class)->set('email', 'nobody@example.test')->call('sendResetLink')
        ->assertHasNoErrors()->assertSet('sent', true);

    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertCount(1);
});

it('verifies an email from the signed link', function () {
    $user = User::factory()->candidate()->unverified()->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->actingAs($user)->get($url)->assertRedirect(route('candidate.dashboard').'?verified=1');
    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('rejects a verification link with a bad signature', function () {
    $user = User::factory()->candidate()->unverified()->create();

    $this->actingAs($user)->get("/verify-email/{$user->id}/".sha1($user->email))->assertForbidden();
    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('marks every private area noindex', function (string $type, string $path) {
    $this->actingAs(User::factory()->{$type}()->create())
        ->get($path)
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with([
    ['candidate', '/candidate/dashboard'],
    ['candidate', '/candidate/applications'],
    ['employer', '/employer/dashboard'],
    ['employer', '/employer/jobs'],
]);
