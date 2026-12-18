<?php

use App\Enums\CompanyStatus;
use App\Filament\Widgets\ModerationQueueStats;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Livewire\Livewire;

function ownerOfCompanyWithStatus(CompanyStatus $status): User
{
    $company = Company::factory()->create(['status' => $status]);

    return User::find($company->owner_id)->assignRole('employer');
}

it('lets only an approved company post jobs', function (CompanyStatus $status, bool $canPost) {
    expect(ownerOfCompanyWithStatus($status)->can('create', Job::class))->toBe($canPost);
})->with([
    'pending' => [CompanyStatus::PENDING, false],
    'approved' => [CompanyStatus::APPROVED, true],
    'rejected' => [CompanyStatus::REJECTED, false],
    'suspended' => [CompanyStatus::SUSPENDED, false],
]);

it('tells a pending employer their company is waiting, with no post button', function () {
    $this->actingAs(ownerOfCompanyWithStatus(CompanyStatus::PENDING))
        ->get('/employer/dashboard')
        ->assertOk()
        ->assertSee(__('Your company is waiting for review'))
        ->assertDontSee(__('Post a job'));
});

it('gives an approved employer the post button and no review notice', function () {
    $this->actingAs(ownerOfCompanyWithStatus(CompanyStatus::APPROVED))
        ->get('/employer/dashboard')
        ->assertOk()
        ->assertSee(__('Post a job'))
        ->assertDontSee(__('Your company is waiting for review'));
});

it('counts a new company in the moderators review queue', function () {
    Company::factory()->create(['status' => CompanyStatus::PENDING]);

    // Filament loads stat widgets lazily, so test the widget itself.
    $this->actingAs(User::factory()->admin()->create()->assignRole('moderator'));

    Livewire::test(ModerationQueueStats::class)
        ->assertSeeInOrder([__('Companies waiting for review'), '1']);
});

it('needs a confirmed email before an approved company can post', function () {
    $owner = ownerOfCompanyWithStatus(CompanyStatus::APPROVED);
    $owner->forceFill(['email_verified_at' => null])->save();

    expect($owner->can('create', Job::class))->toBeFalse();

    $this->actingAs($owner)
        ->get('/employer/dashboard')
        ->assertOk()
        ->assertSee(__('Confirm your email address'))
        ->assertDontSee(__('Post a job'));

    $owner->markEmailAsVerified();
    expect($owner->fresh()->can('create', Job::class))->toBeTrue();
});
