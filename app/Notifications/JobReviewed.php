<?php

namespace App\Notifications;

use App\Enums\JobStatus;
use App\Enums\RejectionReason;
use App\Models\Job;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells whoever posted a job what review decided. */
class JobReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Job $job) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->job->title;
        $reason = RejectionReason::tryFrom((string) $this->job->rejection_reason_code)?->label();
        $note = $this->job->rejection_note;

        $mail = match ($this->job->status) {
            JobStatus::APPROVED => (new MailMessage)
                ->subject(__('":title" is live on ROKZ', ['title' => $title]))
                ->line(__('Your job ":title" is live. It stays open until :date unless you close it.', [
                    'title' => $title,
                    'date' => $this->job->expires_at?->toFormattedDateString(),
                ]))
                ->action(__('See your jobs'), route('employer.jobs')),
            JobStatus::CHANGES_REQUESTED => (new MailMessage)
                ->subject(__('Changes needed for ":title"', ['title' => $title]))
                ->line(__('A moderator asked for changes before ":title" can go live.', ['title' => $title]))
                ->action(__('Fix the job'), route('employer.jobs.edit', $this->job)),
            default => (new MailMessage)
                ->subject(__('":title" was not approved', ['title' => $title]))
                ->line(__('A moderator could not approve ":title".', ['title' => $title]))
                ->action(__('Fix and resubmit'), route('employer.jobs.edit', $this->job)),
        };

        if ($reason) {
            $mail->line(__('Reason: :reason', ['reason' => $reason]));
        }

        if ($note) {
            $mail->line(__('Moderator note: :note', ['note' => $note]));
        }

        return $mail;
    }
}
