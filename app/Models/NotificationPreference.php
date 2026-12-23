<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A notification a user turned off (or back on). No row means it is on. */
class NotificationPreference extends Model
{
    public const JOB_ALERTS = 'job_alerts';

    protected $fillable = ['channel', 'type', 'is_enabled'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }
}
