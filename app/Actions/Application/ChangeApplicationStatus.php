<?php

namespace App\Actions\Application;

use App\Enums\ApplicationRejectionReason;
use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\ApplicationStatusHistory;
use App\Models\User;
use App\Notifications\ApplicationStatusChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The employer moves an application along, or turns it down. The candidate is emailed each time. */
class ChangeApplicationStatus
{
    public const MAX_MESSAGE = 1000;

    /** @return list<ApplicationStatus> stages an employer can choose; rejecting goes through reject() */
    public static function stages(): array
    {
        return [ApplicationStatus::SCREENING, ApplicationStatus::SHORTLISTED, ApplicationStatus::INTERVIEW, ApplicationStatus::OFFERED, ApplicationStatus::HIRED];
    }

    /** @return array<string, mixed> */
    public static function rejectRules(): array
    {
        return [
            'reason' => ['required', Rule::enum(ApplicationRejectionReason::class)],
            'message' => ['nullable', 'string', 'max:'.self::MAX_MESSAGE, 'required_if:reason,'.ApplicationRejectionReason::OTHER->value],
        ];
    }

    /** @return array<string, string> */
    public static function rejectMessages(): array
    {
        return [
            'reason.*' => __('Choose a reason.'),
            'message.required_if' => __('Write a short message when you choose "Other".'),
            'message.max' => __('Keep the message under :max characters.', ['max' => self::MAX_MESSAGE]),
        ];
    }

    public function moveTo(Application $application, ApplicationStatus $to, User $actor): Application
    {
        if (! in_array($to, self::stages(), true)) {
            throw ValidationException::withMessages(['stage' => __('Choose a stage from the list.')]);
        }

        return $this->change($application, $to, $actor, ['rejection_reason_code' => null, 'rejection_message' => null]);
    }

    /** @param  array<string, mixed>  $data */
    public function reject(Application $application, array $data, User $actor): Application
    {
        $data = Validator::make($data, self::rejectRules(), self::rejectMessages())->validate();
        $message = trim((string) ($data['message'] ?? ''));

        return $this->change($application, ApplicationStatus::REJECTED, $actor, [
            'rejection_reason_code' => $data['reason'],
            'rejection_message' => $message === '' ? null : $message,
        ]);
    }

    /** @param  array<string, string|null>  $rejection */
    private function change(Application $application, ApplicationStatus $to, User $actor, array $rejection): Application
    {
        Gate::forUser($actor)->authorize('changeStatus', $application);

        $changed = DB::transaction(function () use ($application, $to, $actor, $rejection) {
            // The candidate may be withdrawing, or a colleague deciding, at the same moment.
            $locked = Application::query()->lockForUpdate()->findOrFail($application->id);
            $from = $locked->status;

            if ($from === ApplicationStatus::WITHDRAWN) {
                throw ValidationException::withMessages(['stage' => __('The candidate withdrew this application.')]);
            }
            if ($from === $to) {
                throw ValidationException::withMessages(['stage' => __('The application is already at this stage.')]);
            }

            $locked->forceFill(['status' => $to, 'status_updated_at' => now(), ...$rejection])->save();
            ApplicationStatusHistory::create([
                'application_id' => $locked->id,
                'from_status' => $from->value,
                'to_status' => $to->value,
                'changed_by' => $actor->id,
            ]);

            return $locked;
        });

        $changed->candidate?->notify(new ApplicationStatusChanged($changed, $to));

        return $changed;
    }
}
