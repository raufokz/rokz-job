<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\User;
use App\Services\AuthRedirectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_redirects_to_candidate_dashboard()
    {
        $user = User::factory()->create([
            'user_type' => UserType::CANDIDATE,
            'status' => UserStatus::ACTIVE,
        ]);

        $url = AuthRedirectService::redirectUrl($user);

        $this->assertEquals(route('candidate.dashboard'), $url);
    }

    public function test_employer_redirects_to_employer_dashboard()
    {
        $user = User::factory()->create([
            'user_type' => UserType::EMPLOYER,
            'status' => UserStatus::ACTIVE,
        ]);

        $url = AuthRedirectService::redirectUrl($user);

        $this->assertEquals(route('employer.dashboard'), $url);
    }

    public function test_admin_redirects_to_admin_panel()
    {
        $user = User::factory()->create([
            'user_type' => UserType::ADMIN,
            'status' => UserStatus::ACTIVE,
        ]);

        $url = AuthRedirectService::redirectUrl($user);

        $this->assertEquals('/admin', $url);
    }
}
