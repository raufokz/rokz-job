<?php

namespace App\Actions\Account;

use App\Models\User;
use App\Notifications\PasswordChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sets a new password. Every other device is signed out: sessions carry the password's hash
 * (AuthenticateSession middleware) and "remember me" cookies the token changed here.
 */
class ChangePassword
{
    public function __construct(private ConfirmPassword $confirm) {}

    public function handle(User $user, #[\SensitiveParameter] string $current, #[\SensitiveParameter] string $new): void
    {
        $this->confirm->handle($user, $current, 'current_password');

        $user->forceFill(['password' => $new, 'remember_token' => Str::random(60)])->save();
        // A reset link someone already asked for must not undo this.
        DB::table('password_reset_tokens')->where('email', $user->email)->delete();

        $user->notify(new PasswordChanged);
    }
}
