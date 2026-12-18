<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CandidateRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_candidate_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register/candidate');

        $response->assertStatus(200);
    }

    public function test_new_candidate_can_register()
    {
        Livewire::test('auth.register-candidate')
            ->set('name', 'Test Candidate')
            ->set('email', 'candidate.test@example.com')
            ->set('password', 'password123!')
            ->set('password_confirmation', 'password123!')
            ->set('terms', true)
            ->call('register')
            ->assertRedirect(route('candidate.dashboard'));

        $this->assertAuthenticated();

        $user = User::where('email', 'candidate.test@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(UserType::CANDIDATE->value, is_string($user->user_type) ? $user->user_type : $user->user_type->value);
        $this->assertTrue($user->hasRole('candidate'));
        $this->assertNotNull($user->candidateProfile);
    }
}
