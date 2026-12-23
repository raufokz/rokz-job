<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Warns the old address: when a change is asked for (still time to stop it), and when it is done. */
class EmailChangeNotice extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public bool $done) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->done) {
            return (new MailMessage)
                ->subject(__('Your ROKZ email was changed'))
                ->line(__('Your ROKZ account now uses a different email address. You can no longer sign in with this one.'))
                ->line(__('If this was not you, contact ROKZ support.'));
        }

        return (new MailMessage)
            ->subject(__('Someone asked to change your ROKZ email'))
            ->line(__('We sent a confirmation link to a new address for your account. Until it is opened, this email stays in use.'))
            ->line(__('If this was not you, reset your password now, then cancel the change in your settings.'))
            ->action(__('Reset my password'), route('password.request'));
    }
}
