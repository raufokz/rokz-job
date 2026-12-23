<?php

use App\Models\Company;
use App\Models\User;

/*
| Every portal route against every kind of visitor.
| ok        → 200
| login     → redirect to /login (guest)
| home:X    → redirect to that user's own dashboard
| forbidden → 403
*/

$expectations = [
    '/candidate/dashboard' => ['guest' => 'login', 'candidate' => 'ok', 'employer' => 'home', 'moderator' => 'home'],
    '/candidate/profile' => ['guest' => 'login', 'candidate' => 'ok', 'employer' => 'home', 'moderator' => 'home'],
    '/candidate/cv' => ['guest' => 'login', 'candidate' => 'ok', 'employer' => 'home', 'moderator' => 'home'],
    '/candidate/cv/new' => ['guest' => 'login', 'candidate' => 'ok', 'employer' => 'home', 'moderator' => 'home'],
    '/candidate/applications' => ['guest' => 'login', 'candidate' => 'ok', 'employer' => 'home', 'moderator' => 'home'],
    '/candidate/saved-jobs' => ['guest' => 'login', 'candidate' => 'ok', 'employer' => 'home', 'moderator' => 'home'],
    '/candidate/alerts' => ['guest' => 'login', 'candidate' => 'ok', 'employer' => 'home', 'moderator' => 'home'],
    '/candidate/settings' => ['guest' => 'login', 'candidate' => 'ok', 'employer' => 'home', 'moderator' => 'home'],
    '/employer/settings' => ['guest' => 'login', 'candidate' => 'home', 'employer' => 'ok', 'moderator' => 'home'],
    '/employer/dashboard' => ['guest' => 'login', 'candidate' => 'home', 'employer' => 'ok', 'moderator' => 'home'],
    '/employer/jobs' => ['guest' => 'login', 'candidate' => 'home', 'employer' => 'ok', 'moderator' => 'home'],
    '/employer/jobs/create' => ['guest' => 'login', 'candidate' => 'home', 'employer' => 'ok', 'moderator' => 'home'],
    '/employer/applicants' => ['guest' => 'login', 'candidate' => 'home', 'employer' => 'ok', 'moderator' => 'home'],
    '/employer/company' => ['guest' => 'login', 'candidate' => 'home', 'employer' => 'ok', 'moderator' => 'home'],
    '/admin' => ['guest' => 'admin-login', 'candidate' => 'forbidden', 'employer' => 'forbidden', 'moderator' => 'ok'],
    '/verify-email' => ['guest' => 'login', 'candidate' => 'ok', 'employer' => 'ok', 'moderator' => 'ok'],
];

$homes = [
    'candidate' => '/candidate/dashboard',
    'employer' => '/employer/dashboard',
    'moderator' => '/admin',
];

foreach ($expectations as $path => $byVisitor) {
    foreach ($byVisitor as $visitor => $expected) {
        it("gives {$visitor} '{$expected}' on {$path}", function () use ($path, $visitor, $expected, $homes) {
            $user = match ($visitor) {
                'guest' => null,
                'candidate' => User::factory()->candidate()->create()->assignRole('candidate'),
                'employer' => User::find(Company::factory()->create()->owner_id)->assignRole('employer'),
                'moderator' => User::factory()->admin()->create()->assignRole('moderator'),
            };

            $response = $user ? $this->actingAs($user)->get($path) : $this->get($path);

            match ($expected) {
                'ok' => $response->assertOk(),
                'login' => $response->assertRedirect(route('login')),
                'admin-login' => $response->assertRedirect('/admin/login'),
                'home' => $response->assertRedirect(url($homes[$visitor])),
                'forbidden' => $response->assertForbidden(),
            };
        });
    }
}

it('serves the public pages to everyone', function (string $path) {
    $this->get($path)->assertOk();
})->with(['/', '/login', '/register/candidate', '/register/employer', '/forgot-password']);
