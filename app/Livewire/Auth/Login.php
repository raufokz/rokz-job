<?php

namespace App\Livewire\Auth;

use App\Enums\UserStatus;
use App\Services\AuthRedirectService;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public bool $attempted = false;

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['email' => __('email'), 'password' => __('password')];
    }

    public function login(): mixed
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->attempted = true;

        $this->validate();

        // 5 attempts per minute per email + IP.
        $this->ensureIsNotRateLimited();

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($this->throttleKey());

        $user = Auth::user();

        if ($user->status === UserStatus::SUSPENDED) {
            Auth::guard('web')->logout();

            throw ValidationException::withMessages([
                'email' => __('Your account has been suspended. Contact support if you think this is a mistake.'),
            ]);
        }

        $user->forceFill(['last_login_at' => now()])->save();
        session()->regenerate();

        return $this->redirectIntended(AuthRedirectService::redirectUrl($user));
    }

    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)]),
        ]);
    }

    protected function throttleKey(): string
    {
        return Str::transliterate($this->email.'|'.request()->ip());
    }

    public function render(): View
    {
        return view('livewire.auth.login')->layout('layouts.guest', ['title' => __('Log in')]);
    }
}
