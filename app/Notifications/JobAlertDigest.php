<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mime\Email;

/** New jobs for a candidate's alerts, with one-click unsubscribe (RFC 8058). */
class JobAlertDigest extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param  list<array{name: string, total: int, url: string, jobs: list<array{title: string, details: string, url: string}>}>  $groups */
    public function __construct(public array $groups) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // No expiry: an unsubscribe link has to work for as long as the email exists.
        $unsubscribe = URL::signedRoute('unsubscribe.job-alerts', ['user' => $notifiable->getKey()]);
        $more = count($this->groups) - 1;

        return (new MailMessage)
            ->subject(__('New jobs: :name', ['name' => $this->groups[0]['name']]).($more > 0 ? ' '.trans_choice('{1} and 1 more alert|[2,*] and :count more alerts', $more, ['count' => $more]) : ''))
            ->markdown('mail.job-alerts', ['groups' => $this->groups, 'unsubscribe' => $unsubscribe])
            ->withSymfonyMessage(function (Email $message) use ($unsubscribe) {
                $message->getHeaders()->addTextHeader('List-Unsubscribe', '<'.$unsubscribe.'>');
                $message->getHeaders()->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
    }
}
