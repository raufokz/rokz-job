<?php

namespace App\Actions\Application;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** The first time company staff open an application, the candidate's timeline shows it (spec §3.6). */
class MarkApplicationViewed
{
    public function handle(Application $application, User $viewer): void
    {
        if ($application->is_viewed_by_employer || ! $viewer->isStaffOf($application->company_id)) {
            return;
        }

        DB::transaction(function () use ($application, $viewer) {
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);
            if ($locked->is_viewed_by_employer) {
                return;
            }

            $locked->forceFill(['is_viewed_by_employer' => true, 'viewed_at' => now()]);

            // A withdrawn application stays withdrawn.
            if ($locked->status === ApplicationStatus::APPLIED) {
                $locked->forceFill(['status' => ApplicationStatus::VIEWED, 'status_updated_at' => now()]);
                ApplicationStatusHistory::create([
                    'application_id' => $locked->id,
                    'from_status' => ApplicationStatus::APPLIED->value,
                    'to_status' => ApplicationStatus::VIEWED->value,
                    'changed_by' => $viewer->id,
                ]);
            }

            $locked->save();
        });
    }
}
