<?php

namespace App\Actions\Account;

use App\Enums\EmailPreference;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Turns one kind of email on or off. User::wantsEmail() reads it. */
class SetEmailPreference
{
    public function handle(User $user, EmailPreference $type, bool $enabled): void
    {
        DB::transaction(function () use ($user, $type, $enabled) {
            // A mail client can send the unsubscribe request twice at once.
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $user->notificationPreferences()->updateOrCreate(
                ['channel' => 'email', 'type' => $type->value],
                ['is_enabled' => $enabled],
            );
        });
    }
}
