<?php

namespace App\Filament\Resources\JobReports;

use App\Actions\Job\ResolveJobReport;
use App\Enums\JobReportReason;
use App\Enums\JobReportStatus;
use App\Filament\Resources\JobReports\Pages\ListJobReports;
use App\Filament\Resources\Jobs\JobResource;
use App\Models\JobReport;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class JobReportResource extends Resource
{
    protected static ?string $model = JobReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('Job reports');
    }

    public static function getNavigationBadge(): ?string
    {
        $open = JobReport::query()->whereIn('status', [JobReportStatus::PENDING, JobReportStatus::INVESTIGATING])->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['job.company:id,name', 'reporter:id,name', 'handler:id,name']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'asc')
            ->columns([
                TextColumn::make('job.title')->label(__('Job'))->weight('bold')->wrap()
                    ->description(fn (JobReport $r) => $r->job?->company?->name)
                    ->url(fn (JobReport $r) => $r->job ? JobResource::getUrl('view', ['record' => $r->job]) : null),
                TextColumn::make('reason_code')->label(__('Reason'))->badge()
                    ->formatStateUsing(fn (JobReportReason $state) => $state->label())
                    ->color(fn (JobReportReason $state) => in_array($state, [JobReportReason::ASKS_FOR_MONEY, JobReportReason::SCAM], true) ? 'danger' : 'gray'),
                TextColumn::make('description')->label(__('Details'))->wrap()->limit(160)->placeholder('—'),
                TextColumn::make('reporter.name')->label(__('Reported by')),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (JobReportStatus $state) => $state->label())
                    ->color(fn (JobReportStatus $state) => $state->isOpen() ? 'warning' : 'gray'),
                TextColumn::make('created_at')->label(__('Reported'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('Status'))
                    ->options(collect(JobReportStatus::cases())->mapWithKeys(fn (JobReportStatus $s) => [$s->value => $s->label()]))
                    ->default(JobReportStatus::PENDING->value),
            ])
            ->recordActions([
                Action::make('resolve')->label(__('Resolve'))->icon(Heroicon::OutlinedCheckCircle)->color('success')
                    ->visible(fn (JobReport $r) => $r->status->isOpen())
                    ->requiresConfirmation()
                    ->modalDescription(__('Use this once you have acted on the job, for example rejected or closed it from the job page.'))
                    ->action(function (JobReport $r) {
                        app(ResolveJobReport::class)->resolve($r, auth()->user());
                        Notification::make()->title(__('Report resolved'))->success()->send();
                    }),
                Action::make('dismiss')->label(__('Dismiss'))->icon(Heroicon::OutlinedXCircle)->color('gray')
                    ->visible(fn (JobReport $r) => $r->status->isOpen())
                    ->requiresConfirmation()
                    ->modalDescription(__('Nothing is wrong with the job. The report is closed and the job stays as it is.'))
                    ->action(function (JobReport $r) {
                        app(ResolveJobReport::class)->dismiss($r, auth()->user());
                        Notification::make()->title(__('Report dismissed'))->success()->send();
                    }),
            ])
            ->emptyStateHeading(__('No reports'))
            ->emptyStateDescription(__('Reports from candidates and employers appear here.'));
    }

    public static function getPages(): array
    {
        return ['index' => ListJobReports::route('/')];
    }
}
