<?php

namespace App\Notifications;

use App\Enums\CompanyStatus;
use App\Models\Company;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CompanyReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Company $company,
        public CompanyStatus $outcome,
        public ?string $note = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->company->name;

        $mail = match ($this->outcome) {
            CompanyStatus::APPROVED => (new MailMessage)
                ->subject(__(':company is approved on ROKZ', ['company' => $name]))
                ->line(__('A moderator approved :company. You can now post jobs.', ['company' => $name]))
                ->action(__('Post a job'), route('employer.jobs.create')),
            CompanyStatus::REJECTED => (new MailMessage)
                ->subject(__(':company was not approved', ['company' => $name]))
                ->line(__('A moderator could not approve :company.', ['company' => $name])),
            CompanyStatus::SUSPENDED => (new MailMessage)
                ->subject(__(':company is suspended', ['company' => $name]))
                ->line(__(':company can no longer post jobs.', ['company' => $name])),
            CompanyStatus::PENDING => (new MailMessage)
                ->subject(__(':company is waiting for review', ['company' => $name])),
        };

        if ($this->note) {
            $mail->line(__('Reason: :note', ['note' => $this->note]));
        }

        return $mail->line(__('Reply to this email if you have questions.'));
    }
}
