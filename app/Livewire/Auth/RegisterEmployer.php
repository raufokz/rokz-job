<?php

namespace App\Livewire\Auth;

use App\Enums\CompanyStatus;
use App\Enums\CompanyTrustTier;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\Company;
use App\Models\User;
use App\Services\AuthRedirectService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class RegisterEmployer extends Component
{
    public string $name = '';
    public string $company_name = '';
    public string $email = '';
    public string $phone = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $terms = false;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
        ];
    }

    public function register()
    {
        $this->validate();

        $user = new User([
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'password' => Hash::make($this->password),
        ]);

        $user->forceFill([
            'user_type' => UserType::EMPLOYER->value,
            'status' => UserStatus::ACTIVE->value,
        ])->save();

        $user->assignRole('employer');

        // Create Company
        $company = new Company([
            'owner_id' => $user->id,
            'name' => $this->company_name,
            'slug' => Str::slug($this->company_name).'-'.Str::random(5),
            'email' => $this->email,
            'phone' => $this->phone,
        ]);
        $company->trust_tier = CompanyTrustTier::TIER_0;
        $company->status = CompanyStatus::APPROVED;
        $company->save();

        // Attach owner in pivot table
        $user->companies()->attach($company->id, [
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->intended(AuthRedirectService::redirectUrl($user));
    }

    public function render()
    {
        return view('livewire.auth.register-employer')->layout('layouts.guest');
    }
}
