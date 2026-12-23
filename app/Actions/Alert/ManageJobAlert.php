<?php

namespace App\Actions\Alert;

use App\Models\JobAlert;
use App\Models\User;

/** Pausing, resuming and deleting: always one of the candidate's own alerts. */
class ManageJobAlert
{
    public function setActive(User $user, int $alertId, bool $active): JobAlert
    {
        $alert = $user->jobAlerts()->findOrFail($alertId);
        $alert->update(['is_active' => $active]);

        return $alert;
    }

    public function delete(User $user, int $alertId): JobAlert
    {
        $alert = $user->jobAlerts()->findOrFail($alertId);
        $alert->delete();

        return $alert;
    }
}
