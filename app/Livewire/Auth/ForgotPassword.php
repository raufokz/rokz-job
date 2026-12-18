<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\ThrottlesByIp;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Password;
use Livewire\Component;

class ForgotPassword extends Component
{
    use ThrottlesByIp;

    public string $email = '';

    public bool $sent = false;

    public bool $attempted = false;

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        return ['email' => ['required', 'string', 'email']];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return ['email' => __('email')];
    }

    public function sendResetLink(): void
    {
        $this->email = mb_strtolower(trim($this->email));
        $this->attempted = true;

        $this->validate();

        // 5 requests per hour per IP.
        $this->throttleByIp('password-reset', 5, 3600, 'email');

        // The same answer whether or not the address has an account, so the form
        // cannot be used to find out who is registered.
        Password::sendResetLink(['email' => $this->email]);

        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.auth.forgot-password')->layout('layouts.guest', ['title' => __('Reset your password')]);
    }
}
