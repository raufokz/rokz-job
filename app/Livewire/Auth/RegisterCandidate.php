<?php

namespace App\Livewire\Auth;

use App\Actions\Auth\RegisterCandidate as RegisterCandidateAction;
use App\Livewire\Concerns\ThrottlesByIp;
use App\Services\AuthRedirectService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class RegisterCandidate extends Component
{
    use ThrottlesByIp;

    public string $name = '';

    public string $email = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $terms = false;

    /** Set on the first submit, so the error summary only appears after one. */
    public bool $attempted = false;

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('full name'),
            'email' => __('email'),
            'password' => __('password'),
            'terms' => __('terms'),
        ];
    }

    /** Inline validation on blur (fields use wire:model.blur). */
    public function updated(string $property): void
    {
        if ($property === 'password_confirmation') {
            $property = 'password';
        }

        if (array_key_exists($property, $this->rules())) {
            $this->validateOnly($property);
        }
    }

    public function register(RegisterCandidateAction $register): mixed
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->attempted = true;

        $validated = $this->validate();

        // 5 accounts per hour per IP.
        $this->throttleByIp('register', 5, 3600, 'email');

        $user = $register->handle($validated);

        Auth::login($user);
        session()->regenerate();

        // Back to the job they were applying for, if they came from one.
        return $this->redirectIntended(AuthRedirectService::redirectUrl($user));
    }

    public function render(): View
    {
        return view('livewire.auth.register-candidate')
            ->layout('layouts.guest', ['title' => __('Create your account')]);
    }
}
