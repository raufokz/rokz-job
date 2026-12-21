<?php

namespace App\Filament\Resources\Companies\Schemas;

use App\Actions\Company\JobAllowance;
use App\Enums\CompanyStatus;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CompanyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Review'))->columns(2)->schema([
                TextEntry::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (CompanyStatus $state) => ucfirst($state->value)),
                TextEntry::make('trust_tier')->label(__('Trust tier'))->formatStateUsing(fn ($state) => $state->value),
                IconEntry::make('is_verified')->label(__('Verified'))->boolean(),
                TextEntry::make('verification_method')->label(__('Verified by'))->placeholder(__('Not verified')),
                TextEntry::make('job_credits')->label(__('Job credits')),
                TextEntry::make('open_jobs')->label(__('Open jobs'))
                    ->getStateUsing(fn ($record) => __(':open (:free free)', [
                        'open' => app(JobAllowance::class)->openCount($record),
                        'free' => JobAllowance::free(),
                    ])),
            ]),
            Section::make(__('Owner'))->columns(2)->schema([
                TextEntry::make('owner.name')->label(__('Name')),
                TextEntry::make('owner.email')->label(__('Email'))->copyable(),
                IconEntry::make('owner.email_verified_at')->label(__('Email verified'))->boolean()
                    ->getStateUsing(fn ($record) => $record->owner?->email_verified_at !== null),
                TextEntry::make('created_at')->label(__('Registered'))->dateTime(),
            ]),
            Section::make(__('Profile'))->columns(2)->schema([
                TextEntry::make('name')->label(__('Company')),
                TextEntry::make('website')->label(__('Website'))->url(fn ($state) => $state, true)->placeholder('—'),
                TextEntry::make('industry.name')->label(__('Industry'))->placeholder('—'),
                TextEntry::make('city.name')->label(__('City'))->placeholder('—'),
                TextEntry::make('company_size')->label(__('Size'))->placeholder('—'),
                TextEntry::make('phone')->label(__('Phone'))->placeholder('—'),
                // Stored purified (RichText::clean), so rendering it as HTML is safe.
                TextEntry::make('about')->label(__('About'))->html()->columnSpanFull()->placeholder('—'),
            ]),
        ]);
    }
}
