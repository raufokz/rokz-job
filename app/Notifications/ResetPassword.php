<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword as BaseResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Laravel's password reset email, sent through the queue. */
class ResetPassword extends BaseResetPassword implements ShouldQueue
{
    use Queueable;
}
