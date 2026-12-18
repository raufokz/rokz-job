<?php

namespace App\Filament\Resources\Jobs\Tables;

use App\Enums\JobStatus;
use App\Filament\Resources\Jobs\Actions\JobModerationActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class JobsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            // Oldest submission first: the queue is first come, first served.
            ->defaultSort('submitted_at', 'asc')
            ->columns([
                TextColumn::make('title')->label(__('Job'))->searchable()->weight('bold')->wrap()
                    ->description(fn ($record) => $record->company?->name),
                TextColumn::make('moderation_flags')->label(__('Warnings'))
                    ->getStateUsing(fn ($record) => count($record->moderation_flags ?? []))
                    ->badge()
                    ->color(fn (int $state) => $state > 0 ? 'danger' : 'gray'),
                TextColumn::make('company.trust_tier')->label(__('Tier'))->formatStateUsing(fn ($state) => $state->value),
                TextColumn::make('quality_score')->label(__('Quality'))->suffix('/100')->sortable(),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (JobStatus $state) => $state->label())
                    ->color(fn (JobStatus $state) => match ($state->badge()) {
                        'success' => 'success',
                        'danger' => 'danger',
                        'warn' => 'warning',
                        'primary' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('submitted_at')->label(__('Submitted'))->since()->sortable()->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(collect(JobStatus::cases())->mapWithKeys(fn (JobStatus $s) => [$s->value => $s->label()]))
                    ->default(JobStatus::PENDING->value),
                Filter::make('flagged')->label(__('Only jobs with warnings'))
                    ->query(fn (Builder $query) => $query->whereNotNull('moderation_flags')),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make(JobModerationActions::all()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    JobModerationActions::bulkApprove(),
                    JobModerationActions::bulkReject(),
                ]),
            ])
            ->emptyStateHeading(__('The queue is empty'))
            ->emptyStateDescription(__('No jobs match this filter. Submitted jobs appear under Waiting for review.'));
    }
}
