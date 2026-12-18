<?php

use App\Models\Application;
use App\Models\Company;
use App\Models\Job;
use App\Models\Resume;
use App\Models\User;

/*
| Cross-company leakage is the most severe bug class in ROKZ.
| These tests pin the global CompanyScope and the policies on top of it.
*/

beforeEach(function () {
    $this->companyA = Company::factory()->create();
    $this->companyB = Company::factory()->create();
    $this->ownerA = User::find($this->companyA->owner_id);
    $this->ownerB = User::find($this->companyB->owner_id);

    $this->jobA = Job::factory()->approved()->create(['company_id' => $this->companyA->id]);
    $this->jobB = Job::factory()->approved()->create(['company_id' => $this->companyB->id]);
});

it('shows an employer only their own company jobs', function () {
    $this->actingAs($this->ownerA);

    expect(Job::pluck('id')->all())->toBe([$this->jobA->id])
        ->and(Job::find($this->jobB->id))->toBeNull();
});

it('shows an employer only their own company applications', function () {
    Application::factory()->create(['job_id' => $this->jobA->id]);
    $applicationB = Application::factory()->create(['job_id' => $this->jobB->id]);

    $this->actingAs($this->ownerA);

    expect(Application::count())->toBe(1)
        ->and(Application::find($applicationB->id))->toBeNull();
});

it('gives an employer without a company no jobs at all', function () {
    $this->actingAs(User::factory()->employer()->create());

    expect(Job::count())->toBe(0);
});

it('lets admins see every company', function () {
    $this->actingAs(User::factory()->admin()->create());

    expect(Job::count())->toBe(2);
});

it('refuses another company job in the policy', function () {
    expect($this->ownerA->can('view', $this->jobA))->toBeTrue()
        ->and($this->ownerA->can('update', $this->jobA))->toBeTrue()
        ->and($this->ownerA->can('view', $this->jobB))->toBeFalse()
        ->and($this->ownerA->can('update', $this->jobB))->toBeFalse();
});

it('lets an interviewer read but not manage', function () {
    $interviewer = User::factory()->employer()->create();
    $this->companyA->users()->attach($interviewer->id, ['role' => 'interviewer', 'joined_at' => now()]);

    $application = Application::factory()->create(['job_id' => $this->jobA->id]);

    expect($interviewer->can('view', $this->jobA))->toBeTrue()
        ->and($interviewer->can('update', $this->jobA))->toBeFalse()
        ->and($interviewer->can('view', $application))->toBeTrue()
        ->and($interviewer->can('changeStatus', $application))->toBeFalse();
});

it('lets only the owner change company details', function () {
    $recruiter = User::factory()->employer()->create();
    $this->companyA->users()->attach($recruiter->id, ['role' => 'recruiter', 'joined_at' => now()]);

    expect($this->ownerA->can('update', $this->companyA))->toBeTrue()
        ->and($recruiter->can('update', $this->companyA))->toBeFalse()
        ->and($this->ownerB->can('update', $this->companyA))->toBeFalse();
});

describe('CV access', function () {
    beforeEach(function () {
        $this->resume = Resume::factory()->create();
        $this->candidate = User::find($this->resume->user_id);
        Application::factory()->create(['job_id' => $this->jobA->id, 'resume_id' => $this->resume->id]);
    });

    it('allows the owning candidate', function () {
        expect($this->candidate->can('download', $this->resume))->toBeTrue();
    });

    it('allows staff of the company the candidate applied to', function () {
        expect($this->ownerA->can('download', $this->resume))->toBeTrue();
    });

    it('refuses staff of any other company', function () {
        expect($this->ownerB->can('download', $this->resume))->toBeFalse();
    });

    it('refuses another candidate', function () {
        expect(User::factory()->candidate()->create()->can('download', $this->resume))->toBeFalse();
    });

    it('allows a super admin but not a moderator', function () {
        $super = User::factory()->admin()->create()->assignRole('super_admin');
        $moderator = User::factory()->admin()->create()->assignRole('moderator');

        expect($super->can('download', $this->resume))->toBeTrue()
            ->and($moderator->can('download', $this->resume))->toBeFalse();
    });
});
