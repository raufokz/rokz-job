<?php

namespace App\Notifications;

use App\Enums\EmailPreference;
use App\Models\Application;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the candidate their application went through. */
class ApplicationSent extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Application $application) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return $notifiable->wantsEmail(EmailPreference::APPLICATION_UPDATES) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $names = ['title' => $this->application->job?->title, 'company' => $this->application->company?->name];

        return (new MailMessage)
            ->subject(__('Application sent: :title', $names))
            ->line(__('Your application for ":title" was sent to :company.', $names))
            ->action(__('See your application'), route('candidate.applications.show', $this->application->id))
            ->line(__('Never pay a fee to get a job. If anyone asks you for money, report the job on ROKZ.'));
    }
}
