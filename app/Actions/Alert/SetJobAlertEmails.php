<?php

namespace App\Actions\Alert;

use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** The one switch over every job alert email. Alerts themselves are kept. */
class SetJobAlertEmails
{
    public function handle(User $user, bool $enabled): void
    {
        DB::transaction(function () use ($user, $enabled) {
            // A mail client can send the unsubscribe request twice at once.
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $user->notificationPreferences()->updateOrCreate(
                ['channel' => 'email', 'type' => NotificationPreference::JOB_ALERTS],
                ['is_enabled' => $enabled],
            );
        });
    }

    public static function enabled(User $user): bool
    {
        return ! $user->notificationPreferences()
            ->where(['channel' => 'email', 'type' => NotificationPreference::JOB_ALERTS, 'is_enabled' => false])->exists();
    }
}
