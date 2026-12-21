<?php

use App\Actions\Auth\RegisterCandidate;
use App\Actions\Auth\RegisterEmployer;
use App\Enums\CompanyStatus;
use App\Enums\CompanyTrustTier;
use App\Enums\UserType;
use App\Models\Company;
use App\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

beforeEach(fn () => Notification::fake());

it('creates a candidate with a linked profile and the candidate role', function () {
    $user = app(RegisterCandidate::class)->handle([
        'name' => 'Ayesha Khan',
        'email' => 'ayesha@example.test',
        'password' => 'a-long-password',
    ]);

    expect($user->user_type)->toBe(UserType::CANDIDATE)
        ->and($user->hasRole('candidate'))->toBeTrue()
        ->and($user->candidateProfile)->not->toBeNull()
        ->and($user->candidateProfile->user_id)->toBe($user->id);

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('creates an employer who owns a new tier 0 company that can post at once', function () {
    $user = app(RegisterEmployer::class)->handle([
        'name' => 'Bilal Ahmed',
        'company_name' => 'Indus Logistics',
        'email' => 'bilal@example.test',
        'phone' => '',
        'password' => 'a-long-password',
    ]);

    $company = $user->primaryCompany();

    expect($user->user_type)->toBe(UserType::EMPLOYER)
        ->and($user->hasRole('employer'))->toBeTrue()
        ->and($user->phone)->toBeNull()
        ->and($company)->toBeInstanceOf(Company::class)
        ->and($company->owner_id)->toBe($user->id)
        ->and($company->trust_tier)->toBe(CompanyTrustTier::TIER_0)
        ->and($company->status)->toBe(CompanyStatus::APPROVED)
        ->and($company->users()->first()->pivot->role)->toBe('owner');

    Notification::assertSentTo($user, VerifyEmail::class);
});

it('does not let a form set who owns a company', function () {
    expect((new Company)->isFillable('owner_id'))->toBeFalse();
});

it('queues the verification email instead of sending it in the request', function () {
    expect(new VerifyEmail)->toBeInstanceOf(ShouldQueue::class);
});
