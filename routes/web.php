<?php

use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\StyleGuideController;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\RegisterCandidate;
use App\Livewire\Auth\RegisterEmployer;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifyEmail;
use App\Livewire\Candidate\Dashboard as CandidateDashboard;
use App\Livewire\Employer\Dashboard as EmployerDashboard;
use App\Http\Middleware\EnsureUserType;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
})->name('home');

// Local Environment Style Guide
Route::get('/style-guide', StyleGuideController::class)->name('style-guide');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', RegisterCandidate::class)->name('register');
    Route::get('/register/candidate', RegisterCandidate::class)->name('register.candidate');
    Route::get('/register/employer', RegisterEmployer::class)->name('register.employer');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

// Email Verification & Authenticated Common Routes
Route::middleware('auth')->group(function () {
    Route::get('/verify-email', VerifyEmail::class)->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('/logout', function () {
        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        return redirect()->route('login');
    })->name('logout');
});

// Candidate Portal Routes
Route::middleware(['auth', EnsureUserType::class.':candidate'])->prefix('candidate')->group(function () {
    Route::get('/dashboard', CandidateDashboard::class)->name('candidate.dashboard');

    Route::get('/resumes', function () {
        return view('livewire.candidate.dashboard');
    })->name('candidate.resumes');

    Route::get('/applications', function () {
        return view('livewire.candidate.dashboard');
    })->name('candidate.applications');

    Route::get('/saved-jobs', function () {
        return view('livewire.candidate.dashboard');
    })->name('candidate.saved-jobs');

    Route::get('/alerts', function () {
        return view('livewire.candidate.dashboard');
    })->name('candidate.alerts');
});

// Free ATS CV Builder Wedge Route
Route::get('/cv-builder', function () {
    return redirect()->route('candidate.dashboard');
})->name('cv.builder');

// Employer Portal Routes
Route::middleware(['auth', EnsureUserType::class.':employer'])->prefix('employer')->group(function () {
    Route::get('/dashboard', EmployerDashboard::class)->name('employer.dashboard');

    Route::get('/jobs', function () {
        return view('livewire.employer.dashboard');
    })->name('employer.jobs');

    Route::get('/jobs/create', function () {
        return view('livewire.employer.dashboard');
    })->name('employer.jobs.create');

    Route::get('/applicants', function () {
        return view('livewire.employer.dashboard');
    })->name('employer.applicants');

    Route::get('/company', function () {
        return view('livewire.employer.dashboard');
    })->name('employer.company');
});

// Admin Portal Route
Route::middleware(['auth', EnsureUserType::class.':admin'])->get('/admin', \App\Livewire\Admin\Dashboard::class)->name('admin.dashboard');

// Public Job Listing Routes (Stubs)
Route::get('/jobs', function () {
    return redirect()->route('home');
})->name('jobs.index');

Route::get('/jobs/{slug}', function ($slug) {
    return redirect()->route('home');
})->name('jobs.show');
