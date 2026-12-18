<?php

namespace App\Livewire\Auth;

use App\Services\AuthRedirectService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class VerifyEmail extends Component
{
    public function sendVerificationNotification()
    {
        if (Auth::user()->hasVerifiedEmail()) {
            return redirect()->intended(AuthRedirectService::redirectUrl(Auth::user()));
        }

        Auth::user()->sendEmailVerificationNotification();

        session()->flash('status', 'verification-link-sent');
    }

    public function logout()
    {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();

        return redirect()->route('login');
    }

    public function render()
    {
        return view('livewire.auth.verify-email')->layout('layouts.guest', ['title' => __('Verify your email')]);
    }
}
