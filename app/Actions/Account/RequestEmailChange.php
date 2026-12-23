<?php

namespace App\Actions\Account;

use App\Models\User;
use App\Notifications\ConfirmNewEmail;
use App\Notifications\EmailChangeNotice;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Starts an email change. Nothing changes until the link sent to the new address is opened
 * by the signed-in user. Input must already be validated.
 */
class RequestEmailChange
{
    public function __construct(private ConfirmPassword $confirm) {}

    public function handle(User $user, string $email, #[\SensitiveParameter] string $password): void
    {
        $this->confirm->handle($user, $password, 'email_password');

        $key = 'change-email:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['new_email' => __('You have asked for several links already. Try again in an hour.')]);
        }
        RateLimiter::hit($key, 3600);

        $user->forceFill(['pending_email' => $email])->save();

        Notification::route('mail', $email)->notify(new ConfirmNewEmail(URL::temporarySignedRoute(
            'account.email.confirm',
            now()->addHour(),
            ['user' => $user->id, 'hash' => self::hash($email)],
        )));
        Notification::route('mail', $user->email)->notify(new EmailChangeNotice(done: false));
    }

    /** Ties a link to one address, so an older link cannot confirm a newer request. */
    public static function hash(string $email): string
    {
        return hash('sha256', $email);
    }

    public function cancel(User $user): void
    {
        $user->forceFill(['pending_email' => null])->save();
    }
}
