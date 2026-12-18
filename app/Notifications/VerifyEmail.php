<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Laravel's verification email, sent through the queue. */
class VerifyEmail extends BaseVerifyEmail implements ShouldQueue
{
    use Queueable;
}
