<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent to the new address. */
class ConfirmNewEmail extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $url) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Confirm your new email for ROKZ'))
            ->line(__('Open this link within 1 hour to use this address for your ROKZ account. If you are asked to sign in, use your current email.'))
            ->action(__('Use this email'), $this->url)
            ->line(__('If you did not ask for this, ignore this email. Nothing will change.'));
    }
}
