<?php

use App\Livewire\Auth\Login;
use App\Models\User;
use Livewire\Livewire;

it('sends each account type to its own home after login', function (string $type, string $role, string $destination) {
    $user = User::factory()->{$type}()->create()->assignRole($role);

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(url($destination));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
})->with([
    'candidate' => ['candidate', 'candidate', '/candidate/dashboard'],
    'employer' => ['employer', 'employer', '/employer/dashboard'],
    'admin' => ['admin', 'moderator', '/admin'],
]);

it('rejects a wrong password with a generic message', function () {
    $user = User::factory()->candidate()->create();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'wrong-password')
        ->call('login')
        ->assertHasErrors(['email'])
        ->assertSee(__('auth.failed'));

    $this->assertGuest();
});

it('sends a signed-in user away from the guest pages', function () {
    $this->actingAs(User::factory()->candidate()->create())
        ->get('/login')
        ->assertRedirect();
});
