<?php

namespace App\Filament\Resources\Jobs;

use App\Enums\JobStatus;
use App\Filament\Resources\Jobs\Pages\ListJobs;
use App\Filament\Resources\Jobs\Pages\ViewJob;
use App\Filament\Resources\Jobs\Schemas\JobInfolist;
use App\Filament\Resources\Jobs\Tables\JobsTable;
use App\Models\Job;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class JobResource extends Resource
{
    protected static ?string $model = Job::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBriefcase;

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('Jobs');
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = Job::query()->where('status', JobStatus::PENDING)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return JobInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return JobsTable::configure($table);
    }

    /** Admins are not company-scoped (CompanyScope lets them through), so this sees every company. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['company', 'city', 'category', 'jobType', 'experienceLevel', 'educationLevel']);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJobs::route('/'),
            'view' => ViewJob::route('/{record}'),
        ];
    }
}
