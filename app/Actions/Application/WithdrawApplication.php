<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** The candidate takes an open application back. It stays on record and cannot be sent again. */
class WithdrawApplication
{
    public function handle(Application $application, User $candidate): Application
    {
        Gate::forUser($candidate)->authorize('withdraw', $application);

        return DB::transaction(function () use ($application, $candidate) {
            // The employer may be changing the status at the same moment.
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);

            if (! $locked->status->isOpen()) {
                throw ValidationException::withMessages(['withdraw' => __('This application is already closed.')]);
            }

            $from = $locked->status;
            $locked->forceFill(['status' => ApplicationStatus::WITHDRAWN, 'status_updated_at' => now()])->save();

            ApplicationStatusHistory::create([
                'application_id' => $locked->id,
                'from_status' => $from->value,
                'to_status' => ApplicationStatus::WITHDRAWN->value,
                'changed_by' => $candidate->id,
            ]);

            return $locked;
        });
    }
}
