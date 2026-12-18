<?php

use App\Actions\Job\ExpireJobs;
use App\Enums\CompanyStatus;
use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\Job;
use Illuminate\Console\Scheduling\Schedule;

it('expires live and paused jobs past their date, and nothing else', function () {
    $overdue = Job::factory()->approved()->create(['expires_at' => now()->subMinute()]);
    $pausedOverdue = Job::factory()->create(['status' => JobStatus::PAUSED, 'expires_at' => now()->subDay()]);
    $fresh = Job::factory()->approved()->create(['expires_at' => now()->addDay()]);
    $closed = Job::factory()->create(['status' => JobStatus::CLOSED, 'expires_at' => now()->subDay()]);

    expect(app(ExpireJobs::class)->handle())->toBe(2)
        ->and($overdue->refresh()->status)->toBe(JobStatus::EXPIRED)
        ->and($pausedOverdue->refresh()->status)->toBe(JobStatus::EXPIRED)
        ->and($fresh->refresh()->status)->toBe(JobStatus::APPROVED)
        ->and($closed->refresh()->status)->toBe(JobStatus::CLOSED);
});

it('runs from the command and is scheduled daily', function () {
    Job::factory()->approved()->create(['expires_at' => now()->subMinute()]);

    $this->artisan('rokz:expire-jobs')->expectsOutputToContain('1 job expired.')->assertSuccessful();

    $events = collect(app(Schedule::class)->events())->filter(fn ($e) => str_contains($e->command, 'rokz:expire-jobs'));
    expect($events)->toHaveCount(1)->and($events->first()->expression)->toBe('10 0 * * *');
});

it('shows only approved, unexpired jobs of approved companies as live', function () {
    $live = Job::factory()->approved()->create(['expires_at' => now()->addDays(5)]);
    Job::factory()->approved()->create(['expires_at' => now()->subDay()]);
    Job::factory()->create(['status' => JobStatus::PENDING]);
    $suspended = Company::factory()->create(['status' => CompanyStatus::SUSPENDED]);
    Job::factory()->approved()->create(['company_id' => $suspended->id, 'expires_at' => now()->addDays(5)]);

    expect(Job::query()->live()->pluck('id')->all())->toBe([$live->id]);
});
