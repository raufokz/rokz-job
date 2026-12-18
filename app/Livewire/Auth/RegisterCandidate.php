<?php

namespace App\Livewire\Auth;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\CandidateProfile;
use App\Models\User;
use App\Services\AuthRedirectService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class RegisterCandidate extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public bool $terms = false;

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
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
            'password' => Hash::make($this->password),
        ]);

        $user->forceFill([
            'user_type' => UserType::CANDIDATE->value,
            'status' => UserStatus::ACTIVE->value,
        ])->save();

        $user->assignRole('candidate');

        // Create initial candidate profile
        CandidateProfile::create([
            'user_id' => $user->id,
            'is_open_to_work' => true,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect()->intended(AuthRedirectService::redirectUrl($user));
    }

    public function render()
    {
        return view('livewire.auth.register-candidate')->layout('layouts.guest');
    }
}
