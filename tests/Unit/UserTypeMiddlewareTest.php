<?php

namespace Tests\Unit;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Http\Middleware\EnsureUserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

class UserTypeMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_allows_user_with_matching_type()
    {
        $user = User::factory()->create([
            'user_type' => UserType::CANDIDATE,
            'status' => UserStatus::ACTIVE,
        ]);

        $this->actingAs($user);

        $request = Request::create('/candidate/dashboard', 'GET');
        $middleware = new EnsureUserType();

        $response = $middleware->handle($request, function () {
            return new Response('OK');
        }, 'candidate');

        $this->assertEquals(200, $response->getStatusCode());
    }

    public function test_redirects_user_with_mismatched_type()
    {
        $user = User::factory()->create([
            'user_type' => UserType::CANDIDATE,
            'status' => UserStatus::ACTIVE,
        ]);

        $this->actingAs($user);

        $request = Request::create('/employer/dashboard', 'GET');
        $middleware = new EnsureUserType();

        $response = $middleware->handle($request, function () {
            return new Response('OK');
        }, 'employer');

        $this->assertEquals(302, $response->getStatusCode());
    }

    public function test_aborts_suspended_user()
    {
        $user = User::factory()->create([
            'user_type' => UserType::CANDIDATE,
            'status' => UserStatus::SUSPENDED,
        ]);

        $this->actingAs($user);

        $request = Request::create('/candidate/dashboard', 'GET');
        $middleware = new EnsureUserType();

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        $middleware->handle($request, function () {
            return new Response('OK');
        }, 'candidate');
    }
}
