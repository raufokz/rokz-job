<?php

namespace App\Filament\Resources\Jobs\Actions;

use App\Actions\Job\ApproveJob;
use App\Actions\Job\RejectJob;
use App\Enums\JobStatus;
use App\Enums\RejectionReason;
use App\Models\Job;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Database\Eloquent\Collection;

/** Approve (A), reject (R) and request changes (C). Keys work on the job page. */
class JobModerationActions
{
    /** @return list<Action> */
    public static function all(bool $withKeys = false): array
    {
        return [self::approve($withKeys), self::reject($withKeys), self::requestChanges($withKeys)];
    }

    private static function pending(): \Closure
    {
        return fn (Job $record) => $record->status === JobStatus::PENDING;
    }

    public static function approve(bool $withKeys = false): Action
    {
        return Action::make('approve')
            ->label(__('Approve'))
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(self::pending())
            ->keyBindings($withKeys ? ['a'] : [])
            ->requiresConfirmation()
            ->modalHeading(fn (Job $record) => __('Approve ":title"?', ['title' => $record->title]))
            ->modalDescription(fn (Job $record) => $record->moderation_flags
                ? __('This job has :count warning(s). It goes live for :days days.', ['count' => count($record->moderation_flags), 'days' => config('rokz.jobs.lifetime_days')])
                : __('It goes live for :days days.', ['days' => config('rokz.jobs.lifetime_days')]))
            ->action(function (Job $record, ApproveJob $approve) {
                $approve->handle($record, auth()->user());
                Notification::make()->title(__('Job approved'))->success()->send();
            });
    }

    public static function reject(bool $withKeys = false): Action
    {
        return Action::make('reject')
            ->label(__('Reject'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(self::pending())
            ->keyBindings($withKeys ? ['r'] : [])
            ->modalHeading(fn (Job $record) => __('Reject ":title"?', ['title' => $record->title]))
            ->modalDescription(__('The employer sees the reason and can fix the job and submit it again.'))
            ->schema(self::reasonFields())
            ->action(function (Job $record, array $data, RejectJob $reject) {
                $reject->reject($record, auth()->user(), RejectionReason::from($data['reason']), $data['note'] ?? null);
                Notification::make()->title(__('Job rejected'))->success()->send();
            });
    }

    public static function requestChanges(bool $withKeys = false): Action
    {
        return Action::make('requestChanges')
            ->label(__('Request changes'))
            ->icon('heroicon-o-pencil-square')
            ->color('warning')
            ->visible(self::pending())
            ->keyBindings($withKeys ? ['c'] : [])
            ->modalHeading(fn (Job $record) => __('Ask for changes to ":title"?', ['title' => $record->title]))
            ->schema([
                Textarea::make('note')->label(__('What should the employer change?'))->required()->minLength(10)->maxLength(1000),
            ])
            ->action(function (Job $record, array $data, RejectJob $reject) {
                $reject->requestChanges($record, auth()->user(), $data['note']);
                Notification::make()->title(__('Changes requested'))->success()->send();
            });
    }

    public static function bulkApprove(): BulkAction
    {
        return BulkAction::make('bulkApprove')
            ->label(__('Approve selected'))
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->requiresConfirmation()
            ->modalDescription(__('Only selected jobs that are waiting for review are approved.'))
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, ApproveJob $approve) {
                $jobs = self::pendingOnly($records);
                foreach ($jobs as $job) {
                    $approve->handle($job, auth()->user());
                }
                $done = count($jobs);
                Notification::make()->title(trans_choice('{1} :count job approved|[2,*] :count jobs approved', $done, ['count' => $done]))->success()->send();
            });
    }

    public static function bulkReject(): BulkAction
    {
        return BulkAction::make('bulkReject')
            ->label(__('Reject selected'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->modalDescription(__('Every selected job waiting for review gets the same reason.'))
            ->schema(self::reasonFields())
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, array $data, RejectJob $reject) {
                $reason = RejectionReason::from($data['reason']);
                $jobs = self::pendingOnly($records);
                foreach ($jobs as $job) {
                    $reject->reject($job, auth()->user(), $reason, $data['note'] ?? null);
                }
                $done = count($jobs);
                Notification::make()->title(trans_choice('{1} :count job rejected|[2,*] :count jobs rejected', $done, ['count' => $done]))->success()->send();
            });
    }

    /** @return list<Job> the selected jobs still waiting for review */
    private static function pendingOnly(Collection $records): array
    {
        $jobs = [];

        foreach ($records as $record) {
            if ($record instanceof Job && $record->status === JobStatus::PENDING) {
                $jobs[] = $record;
            }
        }

        return $jobs;
    }

    /** @return list<Field> */
    private static function reasonFields(): array
    {
        return [
            Select::make('reason')->label(__('Reason'))->options(RejectionReason::options())->required()->live(),
            Textarea::make('note')
                ->label(__('Note to the employer'))
                ->required(fn (Get $get) => $get('reason') === RejectionReason::OTHER->value)
                ->minLength(fn (Get $get) => $get('reason') === RejectionReason::OTHER->value ? 10 : null)
                ->maxLength(1000),
        ];
    }
}
