<?php

use App\Actions\Company\VerifyCompany;
use App\Enums\CompanyStatus;
use App\Enums\CompanyTrustTier;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\Companies\Pages\ViewCompany;
use App\Models\Company;
use App\Models\User;
use App\Notifications\CompanyReviewed;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

beforeEach(function () {
    Notification::fake();
    $this->moderator = User::factory()->admin()->create()->assignRole('moderator');
});

function pendingCompany(): Company
{
    return Company::factory()->create(['status' => CompanyStatus::PENDING]);
}

it('approves a pending company, logs it and emails the owner', function () {
    $company = pendingCompany();

    app(VerifyCompany::class)->approve($company, $this->moderator);

    expect($company->refresh()->status)->toBe(CompanyStatus::APPROVED);
    Notification::assertSentTo($company->owner, CompanyReviewed::class, fn ($n) => $n->outcome === CompanyStatus::APPROVED);
    expect(Activity::query()->where('log_name', 'companies')->where('description', 'approved')
        ->where('causer_id', $this->moderator->id)->exists())->toBeTrue();
});

it('rejects with a reason the owner receives', function () {
    $company = pendingCompany();

    app(VerifyCompany::class)->reject($company, $this->moderator, 'Website does not match the company name.');

    expect($company->refresh()->status)->toBe(CompanyStatus::REJECTED);
    Notification::assertSentTo($company->owner, CompanyReviewed::class, fn ($n) => str_contains($n->note, 'Website'));
});

it('refuses a rejection without a real reason', function () {
    app(VerifyCompany::class)->reject(pendingCompany(), $this->moderator, 'no');
})->throws(InvalidArgumentException::class);

it('suspends only approved companies', function () {
    $company = Company::factory()->create();
    app(VerifyCompany::class)->suspend($company, $this->moderator, 'Several scam reports confirmed.');
    expect($company->refresh()->status)->toBe(CompanyStatus::SUSPENDED);

    app(VerifyCompany::class)->suspend(pendingCompany(), $this->moderator, 'Several scam reports confirmed.');
})->throws(InvalidArgumentException::class);

it('marks a hand-given tier as manual verification and tier 0 as unverified', function () {
    $company = pendingCompany();
    $verify = app(VerifyCompany::class);

    $verify->setTrustTier($company, $this->moderator, CompanyTrustTier::TIER_2);
    expect($company->refresh())
        ->trust_tier->toBe(CompanyTrustTier::TIER_2)
        ->is_verified->toBeTrue()
        ->verification_method->toBe('manual');

    $verify->setTrustTier($company, $this->moderator, CompanyTrustTier::TIER_0);
    expect($company->refresh())->is_verified->toBeFalse()->verification_method->toBeNull();
});

it('never lets an employer moderate a company, even their own', function () {
    $company = pendingCompany();

    app(VerifyCompany::class)->approve($company, $company->owner);
})->throws(AuthorizationException::class);

it('lists pending companies first for a moderator and approves from the row', function () {
    $pending = pendingCompany();
    $approved = Company::factory()->create();
    $this->actingAs($this->moderator);

    Livewire::test(ListCompanies::class)
        ->assertCanSeeTableRecords([$pending])
        ->assertCanNotSeeTableRecords([$approved])
        ->callTableAction('approve', $pending);

    expect($pending->refresh()->status)->toBe(CompanyStatus::APPROVED);
});

it('needs a reason in the reject modal', function () {
    $company = pendingCompany();
    $this->actingAs($this->moderator);

    Livewire::test(ViewCompany::class, ['record' => $company->getRouteKey()])
        ->callAction('reject', data: ['note' => ''])
        ->assertHasActionErrors(['note' => 'required']);

    expect($company->refresh()->status)->toBe(CompanyStatus::PENDING);
});

it('offers no create, edit or delete for companies in the admin panel', function () {
    $this->actingAs($this->moderator);

    $this->get('/admin/companies/create')->assertNotFound();
    expect($this->moderator->can('delete', pendingCompany()))->toBeFalse();
});

it('keeps employers out of the admin company list', function () {
    $this->actingAs(pendingCompany()->owner)->get('/admin/companies')->assertForbidden();
});
