<?php

use App\Livewire\Auth\VerifyEmail;
use App\Models\User;
use App\Notifications\VerifyEmail as VerifyEmailNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(fn () => Notification::fake());

function verificationUrl(User $user): string
{
    return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);
}

it('shows the verification notice to a signed-in user', function () {
    $this->actingAs(User::factory()->candidate()->unverified()->create())
        ->get('/verify-email')
        ->assertOk()
        ->assertSee(__('Verify your email'));
});

it('resends the verification email', function () {
    $user = User::factory()->candidate()->unverified()->create();

    Livewire::actingAs($user)->test(VerifyEmail::class)->call('sendVerificationNotification');

    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

it('verifies an email from the signed link', function () {
    $user = User::factory()->candidate()->unverified()->create();

    $this->actingAs($user)->get(verificationUrl($user))
        ->assertRedirect(route('candidate.dashboard').'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

it('rejects a link without a valid signature', function () {
    $user = User::factory()->candidate()->unverified()->create();

    $this->actingAs($user)->get("/verify-email/{$user->id}/".sha1($user->email))->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('rejects a link meant for someone else', function () {
    $owner = User::factory()->candidate()->unverified()->create();
    $other = User::factory()->candidate()->unverified()->create();

    $this->actingAs($other)->get(verificationUrl($owner))->assertForbidden();

    expect($owner->fresh()->hasVerifiedEmail())->toBeFalse();
});
