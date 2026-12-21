<?php

namespace App\Livewire\Auth;

use App\Actions\Auth\RegisterEmployer as RegisterEmployerAction;
use App\Livewire\Concerns\ThrottlesByIp;
use App\Rules\PermanentEmail;
use App\Services\AuthRedirectService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class RegisterEmployer extends Component
{
    use ThrottlesByIp;

    public string $name = '';

    public string $company_name = '';

    public string $email = '';

    public string $phone = '';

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
            'company_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', new PermanentEmail, 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'terms' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'name' => __('full name'),
            'company_name' => __('company name'),
            'email' => __('work email'),
            'phone' => __('phone'),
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

    public function register(RegisterEmployerAction $register): mixed
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->attempted = true;

        $validated = $this->validate();

        // 5 accounts per hour per IP.
        $this->throttleByIp('register', 5, 3600, 'email');

        $user = $register->handle($validated);

        Auth::login($user);
        session()->regenerate();

        return $this->redirect(AuthRedirectService::redirectUrl($user));
    }

    public function render(): View
    {
        return view('livewire.auth.register-employer')
            ->layout('layouts.guest', ['title' => __('Create an employer account')]);
    }
}
