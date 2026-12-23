<?php

namespace App\Notifications;

use App\Enums\ApplicationStatus;
use App\Enums\EmailPreference;
use App\Models\Application;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the candidate an employer moved their application. The employer's own words are
 * never put in the email: they are read on ROKZ, so a message cannot be used for phishing.
 */
class ApplicationStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    /** The status is passed in: the application may have moved again before the queue runs. */
    public function __construct(public Application $application, public ApplicationStatus $status) {}

    /** @return list<string> */
    public function via(User $notifiable): array
    {
        return $notifiable->wantsEmail(EmailPreference::APPLICATION_UPDATES) ? ['mail'] : [];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $names = ['title' => $this->application->job()->withTrashed()->value('title'), 'company' => $this->application->company?->name];

        $line = match ($this->status) {
            ApplicationStatus::SCREENING => __(':company is reviewing your application for ":title".', $names),
            ApplicationStatus::SHORTLISTED => __('Good news: :company shortlisted you for ":title".', $names),
            ApplicationStatus::INTERVIEW => __(':company wants to interview you for ":title". They will contact you using the details on your CV.', $names),
            ApplicationStatus::OFFERED => __(':company marked your application for ":title" as a job offer. They will contact you with the details.', $names),
            ApplicationStatus::HIRED => __(':company marked you as hired for ":title". Congratulations!', $names),
            ApplicationStatus::REJECTED => __(':company decided not to go ahead with your application for ":title". Any reason they gave is on your application page.', $names),
            default => __('Your application for ":title" at :company was updated.', $names),
        };

        $mail = (new MailMessage)
            ->subject(__('Your application for ":title": :status', [...$names, 'status' => $this->status->label()]))
            ->line($line)
            ->action(__('See your application'), route('candidate.applications.show', $this->application->id));

        return in_array($this->status, [ApplicationStatus::INTERVIEW, ApplicationStatus::OFFERED, ApplicationStatus::HIRED], true)
            ? $mail->line(__('Never pay a fee to get a job. If anyone asks you for money, report the job on ROKZ.'))
            : $mail;
    }
}
