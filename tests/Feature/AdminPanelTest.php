<?php

use App\Actions\Admin\CreateAdmin;
use App\Enums\UserType;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

it('lets a super admin and a moderator into /admin', function (string $role) {
    $admin = User::factory()->admin()->create()->assignRole($role);

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
})->with(['super_admin', 'moderator']);

it('keeps candidates, employers and role-less admins out of /admin', function (User $user) {
    $this->actingAs($user)->get('/admin')->assertForbidden();
})->with([
    'candidate' => fn () => User::factory()->candidate()->create()->assignRole('candidate'),
    'employer' => fn () => User::factory()->employer()->create()->assignRole('employer'),
    'admin without a role' => fn () => User::factory()->admin()->create(),
    'suspended super admin' => fn () => User::factory()->admin()->suspended()->create()->assignRole('super_admin'),
]);

it('sends a guest to the panel login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('creates an admin with the chosen role and a verified email', function () {
    $user = app(CreateAdmin::class)->handle('Sana Malik', 'Sana@Example.test', 'a-long-admin-password', 'moderator');

    expect($user->user_type)->toBe(UserType::ADMIN)
        ->and($user->email)->toBe('sana@example.test')
        ->and($user->hasRole('moderator'))->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeTrue();
});

it('refuses an unknown admin role', function () {
    app(CreateAdmin::class)->handle('X', 'x@example.test', 'a-long-admin-password', 'owner');
})->throws(InvalidArgumentException::class);

it('never seeds sign-in accounts outside local', function () {
    app()->detectEnvironment(fn () => 'production');

    // Run the seeder directly: db:seed itself would stop to ask for confirmation in production.
    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    expect(User::query()->where('email', 'like', '%@rokz.local')->exists())->toBeFalse();
});
