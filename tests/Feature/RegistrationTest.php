<?php

use App\Livewire\Auth\RegisterCandidate;
use App\Livewire\Auth\RegisterEmployer;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(fn () => Notification::fake());

it('renders both sign-up pages', function (string $path) {
    $this->get($path)->assertOk()->assertSee('<label', false);
})->with(['/register/candidate', '/register/employer']);

it('registers a candidate and lands them on the candidate dashboard', function () {
    Livewire::test(RegisterCandidate::class)
        ->set('name', 'Ayesha Khan')
        ->set('email', '  Ayesha@Example.TEST ')
        ->set('password', 'a-long-password')
        ->set('password_confirmation', 'a-long-password')
        ->set('terms', true)
        ->call('register')
        ->assertRedirect(route('candidate.dashboard'));

    $user = User::where('email', 'ayesha@example.test')->firstOrFail();
    $this->assertAuthenticatedAs($user);
    expect($user->candidateProfile)->not->toBeNull();
});

it('registers an employer with a company and lands them on the employer dashboard', function () {
    Livewire::test(RegisterEmployer::class)
        ->set('name', 'Bilal Ahmed')
        ->set('company_name', 'Indus Logistics')
        ->set('email', 'bilal@example.test')
        ->set('password', 'a-long-password')
        ->set('password_confirmation', 'a-long-password')
        ->set('terms', true)
        ->call('register')
        ->assertRedirect(route('employer.dashboard'));

    expect(User::where('email', 'bilal@example.test')->firstOrFail()->primaryCompany()->name)
        ->toBe('Indus Logistics');
});

it('shows every problem at once and creates nothing', function () {
    Livewire::test(RegisterCandidate::class)
        ->set('email', 'not-an-email')
        ->set('password', 'short')
        ->set('password_confirmation', 'different')
        ->call('register')
        ->assertHasErrors(['name', 'email', 'password', 'terms'])
        ->assertSet('attempted', true)
        ->assertSee(__('There are :count problems with this form', ['count' => 4]));

    expect(User::count())->toBe(0);
});

it('refuses an email that already has an account', function () {
    User::factory()->candidate()->create(['email' => 'taken@example.test']);

    Livewire::test(RegisterCandidate::class)
        ->set('email', 'taken@example.test')
        ->assertHasErrors(['email' => 'unique']);
});

it('validates a field when it loses focus, without showing the summary', function () {
    Livewire::test(RegisterCandidate::class)
        ->set('email', 'not-an-email')
        ->assertHasErrors(['email'])
        ->assertSet('attempted', false)
        ->assertDontSee(__('There is 1 problem with this form'));
});
