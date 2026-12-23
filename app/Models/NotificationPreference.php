<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** An email a user turned off (or back on); type is an EmailPreference. No row means it is on. */
class NotificationPreference extends Model
{
    protected $fillable = ['channel', 'type', 'is_enabled'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean'];
    }
}
