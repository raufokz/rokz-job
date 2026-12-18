<?php

namespace App\Filament\Resources\Jobs\Schemas;

use App\Enums\JobStatus;
use App\Enums\RejectionReason;
use App\Models\Job;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class JobInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Warnings'))
                ->description(__('Checks run when the employer submitted. They point at what to read closely; they decide nothing.'))
                ->visible(fn (Job $record) => ! empty($record->moderation_flags))
                ->schema([
                    TextEntry::make('moderation_flags')->hiddenLabel()->listWithLineBreaks()->bulleted()->color('danger'),
                ]),
            Section::make(__('Review'))->columns(3)->schema([
                TextEntry::make('status')->label(__('Status'))->badge()->formatStateUsing(fn (JobStatus $state) => $state->label()),
                TextEntry::make('company.name')->label(__('Company'))
                    ->url(fn (Job $record) => route('filament.admin.resources.companies.view', $record->company_id)),
                TextEntry::make('company.trust_tier')->label(__('Company tier'))->formatStateUsing(fn ($state) => $state->value),
                TextEntry::make('quality_score')->label(__('Quality'))->suffix('/100'),
                TextEntry::make('submitted_at')->label(__('Submitted'))->dateTime()->placeholder('—'),
                TextEntry::make('expires_at')->label(__('Expires'))->dateTime()->placeholder('—'),
                TextEntry::make('rejection_reason_code')->label(__('Reason given'))
                    ->formatStateUsing(fn ($state) => RejectionReason::tryFrom($state)?->label())
                    ->visible(fn (Job $record) => $record->rejection_reason_code !== null),
                TextEntry::make('rejection_note')->label(__('Note given'))->columnSpan(2)
                    ->visible(fn (Job $record) => $record->rejection_note !== null),
            ]),
            Section::make(__('Job as candidates will see it'))->columns(2)->schema([
                TextEntry::make('title')->label(__('Title'))->columnSpanFull()->weight('bold'),
                TextEntry::make('location')->label(__('Location'))->getStateUsing(fn (Job $record) => $record->locationLabel()),
                TextEntry::make('salary')->label(__('Salary'))->getStateUsing(fn (Job $record) => $record->salaryLabel() ?? __('Not shown')),
                TextEntry::make('jobType.name')->label(__('Job type')),
                TextEntry::make('experienceLevel.name')->label(__('Experience')),
                TextEntry::make('apply_method')->label(__('Apply'))->formatStateUsing(fn ($state) => $state->label()),
                TextEntry::make('apply_target')->label(__('Applications go to'))
                    ->getStateUsing(fn (Job $record) => $record->external_url ?? $record->apply_email)
                    ->visible(fn (Job $record) => $record->external_url !== null || $record->apply_email !== null),
                // These four are purified on save (RichText), so rendering them as HTML is safe.
                TextEntry::make('description')->label(__('About the job'))->html()->columnSpanFull(),
                TextEntry::make('responsibilities')->label(__('Responsibilities'))->html()->columnSpanFull()->placeholder('—'),
                TextEntry::make('requirements')->label(__('Requirements'))->html()->columnSpanFull()->placeholder('—'),
                TextEntry::make('benefits')->label(__('Benefits'))->html()->columnSpanFull()->placeholder('—'),
            ]),
        ]);
    }
}
