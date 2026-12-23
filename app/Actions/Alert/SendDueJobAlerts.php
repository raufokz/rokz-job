<?php

namespace App\Actions\Alert;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Jobs\SendJobAlertDigest;
use App\Models\JobAlert;
use App\Models\NotificationPreference;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Queues one digest for each candidate with an alert to check. Safe to run again:
 * the digest itself decides what is still due.
 */
class SendDueJobAlerts
{
    /** @return int candidates queued */
    public function handle(): int
    {
        $count = 0;

        self::recipients()->whereIn('users.id', JobAlert::query()->due(self::now())->select('user_id'))->select('users.id')
            ->chunkById(500, function ($users) use (&$count) {
                foreach ($users as $user) {
                    SendJobAlertDigest::dispatch($user->id);
                    $count++;
                }
            });

        return $count;
    }

    /** The day an alert belongs to is a Pakistani day, whatever the server clock says. */
    public static function now(): Carbon
    {
        return Carbon::now((string) config('rokz.alerts.timezone'));
    }

    /**
     * Candidates who can be emailed: confirmed address, not unsubscribed, and the address
     * has never bounced or been reported as spam.
     *
     * @return Builder<User>
     */
    public static function recipients(): Builder
    {
        return User::query()
            ->where('user_type', UserType::CANDIDATE)
            ->where('status', UserStatus::ACTIVE)
            ->whereNotNull('email_verified_at')
            ->whereNotIn('email', DB::table('email_suppressions')->select('email'))
            ->whereDoesntHave('notificationPreferences', fn (Builder $q) => $q
                ->where(['channel' => 'email', 'type' => NotificationPreference::JOB_ALERTS, 'is_enabled' => false]));
    }
}
