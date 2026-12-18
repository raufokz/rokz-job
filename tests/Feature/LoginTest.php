<?php

namespace Tests\Feature;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_candidate_redirected_to_candidate_dashboard()
    {
        $user = User::factory()->create([
            'email' => 'cand@test.com',
            'password' => Hash::make('password'),
            'user_type' => UserType::CANDIDATE,
            'status' => UserStatus::ACTIVE,
        ]);

        Livewire::test('auth.login')
            ->set('email', 'cand@test.com')
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('candidate.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_employer_redirected_to_employer_dashboard()
    {
        $user = User::factory()->create([
            'email' => 'emp@test.com',
            'password' => Hash::make('password'),
            'user_type' => UserType::EMPLOYER,
            'status' => UserStatus::ACTIVE,
        ]);

        Livewire::test('auth.login')
            ->set('email', 'emp@test.com')
            ->set('password', 'password')
            ->call('login')
            ->assertRedirect(route('employer.dashboard'));

        $this->assertAuthenticatedAs($user);
    }
}
