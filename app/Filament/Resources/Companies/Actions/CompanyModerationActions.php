<?php

namespace App\Filament\Resources\Companies\Actions;

use App\Actions\Company\VerifyCompany;
use App\Enums\CompanyStatus;
use App\Enums\CompanyTrustTier;
use App\Enums\JobStatus;
use App\Models\Company;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;

/** The same four decisions on the list rows and the company page. */
class CompanyModerationActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [self::approve(), self::reject(), self::suspend(), self::trustTier()];
    }

    public static function approve(): Action
    {
        return Action::make('approve')
            ->label(__('Approve'))
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->visible(fn (Company $record) => $record->status !== CompanyStatus::APPROVED)
            ->requiresConfirmation()
            ->modalHeading(fn (Company $record) => __('Approve :company?', ['company' => $record->name]))
            ->modalDescription(__('The company can post jobs straight away, and the owner gets an email.'))
            ->action(function (Company $record, VerifyCompany $verify) {
                $verify->approve($record, auth()->user());
                Notification::make()->title(__('Company approved'))->success()->send();
            });
    }

    public static function reject(): Action
    {
        return Action::make('reject')
            ->label(__('Reject'))
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (Company $record) => $record->status === CompanyStatus::PENDING)
            ->modalHeading(fn (Company $record) => __('Reject :company?', ['company' => $record->name]))
            ->modalDescription(__('The company will not be able to post jobs. The owner sees your reason in an email.'))
            ->schema([
                Textarea::make('note')->label(__('Reason sent to the owner'))->required()->minLength(10)->maxLength(1000),
            ])
            ->action(function (Company $record, array $data, VerifyCompany $verify) {
                $verify->reject($record, auth()->user(), $data['note']);
                Notification::make()->title(__('Company rejected'))->success()->send();
            });
    }

    public static function suspend(): Action
    {
        return Action::make('suspend')
            ->label(__('Suspend'))
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->visible(fn (Company $record) => $record->status === CompanyStatus::APPROVED)
            ->modalHeading(fn (Company $record) => __('Suspend :company?', ['company' => $record->name]))
            ->modalDescription(fn (Company $record) => trans_choice(
                '{0} The company will not be able to post jobs.|{1} Its :count live job will be hidden and it cannot post new ones.|[2,*] Its :count live jobs will be hidden and it cannot post new ones.',
                $record->jobs()->where('status', JobStatus::APPROVED)->count(),
            ))
            ->schema([
                Textarea::make('note')->label(__('Reason sent to the owner'))->required()->minLength(10)->maxLength(1000),
            ])
            ->action(function (Company $record, array $data, VerifyCompany $verify) {
                $verify->suspend($record, auth()->user(), $data['note']);
                Notification::make()->title(__('Company suspended'))->success()->send();
            });
    }

    public static function trustTier(): Action
    {
        return Action::make('trustTier')
            ->label(__('Set trust tier'))
            ->icon('heroicon-o-shield-check')
            ->color('gray')
            ->fillForm(fn (Company $record) => ['tier' => $record->trust_tier->value])
            ->schema([
                Select::make('tier')
                    ->label(__('Trust tier'))
                    ->options([
                        CompanyTrustTier::TIER_0->value => __('0 · Not verified'),
                        CompanyTrustTier::TIER_1->value => __('1 · Verified (jobs still reviewed)'),
                        CompanyTrustTier::TIER_2->value => __('2 · Trusted (jobs skip review)'),
                        CompanyTrustTier::TIER_3->value => __('3 · Partner (jobs skip review)'),
                    ])
                    ->required(),
            ])
            ->action(function (Company $record, array $data, VerifyCompany $verify) {
                $verify->setTrustTier($record, auth()->user(), CompanyTrustTier::from((int) $data['tier']));
                Notification::make()->title(__('Trust tier updated'))->success()->send();
            });
    }
}
