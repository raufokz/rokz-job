<?php

namespace App\Filament\Resources\Companies\Tables;

use App\Enums\CompanyStatus;
use App\Filament\Resources\Companies\Actions\CompanyModerationActions;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CompaniesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'asc')
            ->columns([
                TextColumn::make('name')->label(__('Company'))->searchable()->weight('bold')
                    ->description(fn ($record) => $record->website),
                TextColumn::make('owner.email')->label(__('Owner'))->searchable(),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (CompanyStatus $state) => ucfirst($state->value))
                    ->color(fn (CompanyStatus $state) => match ($state) {
                        CompanyStatus::APPROVED => 'success',
                        CompanyStatus::PENDING => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('trust_tier')->label(__('Tier'))->formatStateUsing(fn ($state) => $state->value),
                IconColumn::make('is_verified')->label(__('Verified'))->boolean(),
                TextColumn::make('created_at')->label(__('Registered'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('Status'))
                    ->options(collect(CompanyStatus::cases())->mapWithKeys(fn ($s) => [$s->value => ucfirst($s->value)]))
                    ->default(CompanyStatus::PENDING->value),
            ])
            ->recordActions([
                ViewAction::make(),
                ActionGroup::make(CompanyModerationActions::all()),
            ])
            ->emptyStateHeading(__('No companies here'))
            ->emptyStateDescription(__('Nothing matches this filter. New companies appear under Pending.'));
    }
}
