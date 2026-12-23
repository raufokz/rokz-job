<?php

use App\Http\Controllers\Auth\ConfirmEmailChangeController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\DownloadResumeController;
use App\Http\Controllers\Public\ArticleController;
use App\Http\Controllers\Public\CompanyController;
use App\Http\Controllers\Public\CvPagesController;
use App\Http\Controllers\Public\ForEmployersController;
use App\Http\Controllers\Public\GovernmentJobsController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\JobShowController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\RobotsController;
use App\Http\Controllers\Public\SalaryGuideController;
use App\Http\Controllers\Public\UnsubscribeJobAlertsController;
use App\Http\Controllers\StyleGuideController;
use App\Http\Middleware\EnsureUserType;
use App\Http\Middleware\NoIndex;
use App\Livewire\Account\Settings;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\RegisterCandidate;
use App\Livewire\Auth\RegisterEmployer;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifyEmail;
use App\Livewire\Candidate\ApplicationDetail;
use App\Livewire\Candidate\Applications;
use App\Livewire\Candidate\Dashboard as CandidateDashboard;
use App\Livewire\Candidate\JobAlerts;
use App\Livewire\Candidate\ProfileEditor;
use App\Livewire\Candidate\ResumeBuilder;
use App\Livewire\Candidate\Resumes;
use App\Livewire\Candidate\SavedJobs;
use App\Livewire\Employer\ApplicantDetail;
use App\Livewire\Employer\Applicants;
use App\Livewire\Employer\CompanyProfile;
use App\Livewire\Employer\Dashboard as EmployerDashboard;
use App\Livewire\Employer\JobsIndex;
use App\Livewire\Employer\JobWizard;
use App\Livewire\Public\JobsIndex as PublicJobsIndex;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');
Route::get('/robots.txt', RobotsController::class)->name('robots');

// Local-only component gallery (the controller 404s elsewhere).
Route::get('/style-guide', StyleGuideController::class)->name('style-guide');

Route::get('/jobs', PublicJobsIndex::class)->middleware('throttle:search')->name('jobs.index');
Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
Route::get('/companies/{slug}', [CompanyController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('companies.show');
Route::get('/categories', [LandingController::class, 'categories'])->name('categories.index');
Route::get('/career-advice', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/career-advice/topic/{slug}', [ArticleController::class, 'topic'])->where('slug', '[a-z0-9-]+')->name('articles.topic');
Route::get('/career-advice/{slug}', [ArticleController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('articles.show');
Route::get('/salary-guide', SalaryGuideController::class)->name('salary-guide');
Route::get('/for-employers', ForEmployersController::class)->name('for-employers');
Route::get('/government-jobs', GovernmentJobsController::class)->name('government-jobs');
Route::get('/locations/{city}', [LandingController::class, 'city'])->where('city', '[a-z0-9-]+')->name('landing.city');
// Spec §11 programmatic page, e.g. /software-technology-jobs-in-lahore.
Route::get('/{category}-jobs-in-{city}', [LandingController::class, 'categoryCity'])
    ->where(['category' => '[a-z0-9-]+', 'city' => '[a-z0-9-]+'])
    ->name('landing.category-city');
// Guests tap 'Sign in to save/report': auth stores this URL as intended, then it returns to the job.
Route::get('/jobs/{slug}/sign-in', fn (string $slug) => redirect()->route('jobs.show', $slug))
    ->middleware('auth')->where('slug', '[a-z0-9-]+')->name('jobs.sign-in');
// Guests tap Apply: sign in or register, then the job page opens with the apply sheet up.
// Someone who still has to verify their email comes back to it from the link in that email.
Route::get('/jobs/{slug}/apply', function (Request $request, string $slug) {
    $sheet = route('jobs.show', ['slug' => $slug, 'apply' => 1]);
    if (! $request->user()->hasVerifiedEmail()) {
        redirect()->setIntendedUrl($sheet);
    }

    return redirect($sheet);
})->middleware('auth')->where('slug', '[a-z0-9-]+')->name('jobs.apply');
Route::get('/jobs/{slug}', JobShowController::class)->where('slug', '[a-z0-9-]+')->name('jobs.show');

Route::get('/cv-builder', [CvPagesController::class, 'builder'])->name('cv.builder');
Route::get('/cv-templates', [CvPagesController::class, 'templates'])->name('cv.templates');
Route::get('/ats-resume-checker', [CvPagesController::class, 'checker'])->name('cv.checker');

/*
|--------------------------------------------------------------------------
| Guest authentication
|--------------------------------------------------------------------------
| Rate limits live in the components: login 5/min per email+IP,
| registration 5/hour per IP, reset links 5/hour per IP.
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::redirect('/register', '/register/candidate')->name('register');
    Route::get('/register/candidate', RegisterCandidate::class)->name('register.candidate');
    Route::get('/register/employer', RegisterEmployer::class)->name('register.employer');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

/*
|--------------------------------------------------------------------------
| Signed in, any account type
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', NoIndex::class])->group(function () {
    Route::get('/verify-email', VerifyEmail::class)->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    // From the email sent to a new address (settings page).
    Route::get('/settings/email/{user}/{hash}', ConfirmEmailChangeController::class)
        ->middleware([EnsureUserType::class.':candidate,employer', 'signed', 'throttle:6,1'])
        ->whereNumber('user')
        ->name('account.email.confirm');

    Route::post('/logout', function (Request $request) {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    })->name('logout');
});

// The link in job alert emails. Signed instead of logged in; POST has no CSRF token because
// mail clients send it themselves (RFC 8058).
Route::middleware(['signed', 'throttle:30,1', NoIndex::class])->group(function () {
    Route::get('/unsubscribe/job-alerts/{user}', [UnsubscribeJobAlertsController::class, 'show'])->whereNumber('user')->name('unsubscribe.job-alerts');
    Route::post('/unsubscribe/job-alerts/{user}', [UnsubscribeJobAlertsController::class, 'store'])->whereNumber('user')
        ->withoutMiddleware(ValidateCsrfToken::class);
});

// CV files: the only route to one. Candidates, employers and super admins share it; ResumePolicy decides.
Route::get('/cv/{resume}/download', DownloadResumeController::class)
    ->withTrashed()
    ->middleware(['auth', 'signed', 'throttle:60,1', NoIndex::class])
    ->name('cv.download');

/*
|--------------------------------------------------------------------------
| Candidate portal
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', EnsureUserType::class.':candidate', NoIndex::class])
    ->prefix('candidate')
    ->name('candidate.')
    ->group(function () {
        Route::get('/dashboard', CandidateDashboard::class)->name('dashboard');

        Route::get('/profile', ProfileEditor::class)->name('profile');
        Route::get('/cv', Resumes::class)->name('resumes');
        Route::get('/cv/new', ResumeBuilder::class)->name('resumes.create');
        Route::get('/cv/{resume}/edit', ResumeBuilder::class)->whereNumber('resume')->name('resumes.edit');
        Route::get('/applications', Applications::class)->name('applications');
        Route::get('/applications/{application}', ApplicationDetail::class)->whereNumber('application')->name('applications.show');
        Route::get('/saved-jobs', SavedJobs::class)->name('saved-jobs');
        Route::get('/alerts', JobAlerts::class)->name('alerts');
        Route::get('/settings', Settings::class)->name('settings');
    });

/*
|--------------------------------------------------------------------------
| Employer portal
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', EnsureUserType::class.':employer', NoIndex::class])
    ->prefix('employer')
    ->name('employer.')
    ->group(function () {
        Route::get('/dashboard', EmployerDashboard::class)->name('dashboard');
        Route::get('/company', CompanyProfile::class)->name('company');
        Route::get('/jobs', JobsIndex::class)->name('jobs');
        Route::get('/jobs/create', JobWizard::class)->name('jobs.create');
        Route::get('/jobs/{job}/edit', JobWizard::class)->name('jobs.edit');

        Route::get('/applicants', Applicants::class)->name('applicants');
        Route::get('/applicants/{application}', ApplicantDetail::class)->whereNumber('application')->name('applicants.show');
        Route::get('/settings', Settings::class)->name('settings');
    });

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
| /admin is the Filament panel (App\Providers\Filament\AdminPanelProvider),
| limited to super_admin and moderator by User::canAccessPanel().
*/
