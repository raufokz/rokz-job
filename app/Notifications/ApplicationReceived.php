<?php

namespace App\Notifications;

use App\Enums\EmailPreference;
use App\Models\Application;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells a company's owners and recruiters that someone applied. The CV is never attached. */
class ApplicationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Application $application) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return $notifiable->wantsEmail(EmailPreference::NEW_APPLICANTS) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $names = ['name' => $this->application->candidate?->name, 'title' => $this->application->job?->title];

        return (new MailMessage)
            ->subject(__('New applicant for ":title"', $names))
            ->line(__(':name applied for ":title" on ROKZ.', $names))
            ->action(__('Open the application'), route('employer.applicants.show', $this->application->id));
    }
}
