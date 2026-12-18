<?php

use App\Actions\Job\ApproveJob;
use App\Actions\Job\RejectJob;
use App\Enums\JobStatus;
use App\Enums\RejectionReason;
use App\Models\Job;
use App\Models\User;
use App\Notifications\JobReviewed;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->moderator = User::factory()->admin()->create()->assignRole('moderator');
    $this->job = Job::factory()->create(['status' => JobStatus::PENDING]);
});

it('queues the review email rather than sending it in the request', function () {
    expect(new JobReviewed($this->job))->toBeInstanceOf(ShouldQueue::class);
});

it('emails the poster when a job is approved, with the expiry date', function () {
    app(ApproveJob::class)->handle($this->job, $this->moderator);

    Notification::assertSentTo($this->job->creator, JobReviewed::class, function (JobReviewed $n) {
        $mail = $n->toMail($this->job->creator);

        return str_contains($mail->subject, 'is live')
            && str_contains(implode(' ', $mail->introLines), $this->job->expires_at->toFormattedDateString());
    });
});

it('includes the reason and note when a job is rejected', function () {
    app(RejectJob::class)->reject($this->job, $this->moderator, RejectionReason::MISLEADING_PAY, 'The range looks too high for this role.');

    Notification::assertSentTo($this->job->creator, JobReviewed::class, function (JobReviewed $n) {
        $mail = $n->toMail($this->job->creator);
        $lines = implode(' ', [...$mail->introLines, ...$mail->outroLines]);

        return str_contains($lines, 'Misleading or unrealistic pay') && str_contains($lines, 'too high');
    });
});

it('links to the edit page when changes are requested', function () {
    app(RejectJob::class)->requestChanges($this->job, $this->moderator, 'Please show the salary.');

    Notification::assertSentTo($this->job->creator, JobReviewed::class,
        fn (JobReviewed $n) => $n->toMail($this->job->creator)->actionUrl === route('employer.jobs.edit', $this->job));
});
