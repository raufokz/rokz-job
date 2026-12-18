<?php

namespace Tests\Feature;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_employer_registration_screen_can_be_rendered()
    {
        $response = $this->get('/register/employer');

        $response->assertStatus(200);
    }

    public function test_new_employer_can_register_and_create_company()
    {
        Livewire::test('auth.register-employer')
            ->set('name', 'Test Employer')
            ->set('company_name', 'Acme Corporation')
            ->set('email', 'employer.test@example.com')
            ->set('phone', '+923001234567')
            ->set('password', 'password123!')
            ->set('password_confirmation', 'password123!')
            ->set('terms', true)
            ->call('register')
            ->assertRedirect(route('employer.dashboard'));

        $this->assertAuthenticated();

        $user = User::where('email', 'employer.test@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(UserType::EMPLOYER->value, is_string($user->user_type) ? $user->user_type : $user->user_type->value);
        $this->assertTrue($user->hasRole('employer'));

        $company = $user->companies()->first();
        $this->assertNotNull($company);
        $this->assertEquals('Acme Corporation', $company->name);
    }
}
