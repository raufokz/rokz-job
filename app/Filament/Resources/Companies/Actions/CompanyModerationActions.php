<?php

namespace App\Filament\Resources\Companies\Actions;

use App\Actions\Company\JobAllowance;
use App\Actions\Company\VerifyCompany;
use App\Enums\CompanyStatus;
use App\Enums\CompanyTrustTier;
use App\Enums\JobStatus;
use App\Models\Company;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;

/** The same four decisions on the list rows and the company page. */
class CompanyModerationActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [self::approve(), self::reject(), self::suspend(), self::trustTier(), self::jobCredits()];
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
                        CompanyTrustTier::TIER_1->value => __('1 · Verified (badge, search boost, Google for Jobs)'),
                        CompanyTrustTier::TIER_2->value => __('2 · Trusted'),
                        CompanyTrustTier::TIER_3->value => __('3 · Partner'),
                    ])
                    ->required(),
            ])
            ->action(function (Company $record, array $data, VerifyCompany $verify) {
                $verify->setTrustTier($record, auth()->user(), CompanyTrustTier::from((int) $data['tier']));
                Notification::make()->title(__('Trust tier updated'))->success()->send();
            });
    }

    public static function jobCredits(): Action
    {
        return Action::make('jobCredits')
            ->label(__('Job credits'))
            ->icon('heroicon-o-ticket')
            ->color('gray')
            ->modalHeading(fn (Company $record) => __('Job credits for :company', ['company' => $record->name]))
            ->modalDescription(fn (Company $record) => __(':company has :credits credits. Each credit lets it keep one more job open beyond the :free free ones.', [
                'company' => $record->name, 'credits' => $record->job_credits, 'free' => JobAllowance::free(),
            ]))
            ->schema([
                TextInput::make('credits')->label(__('Credits to add (negative to remove)'))
                    ->integer()->required()->notIn([0])
                    ->minValue(-JobAllowance::MAX_GRANT)->maxValue(JobAllowance::MAX_GRANT),
                Textarea::make('note')->label(__('Note for the audit log'))->required()->minLength(3)->maxLength(500)
                    ->helperText(__('For example: the payment or agreement this is for.')),
            ])
            ->action(function (Company $record, array $data, JobAllowance $allowance) {
                $allowance->grant($record, auth()->user(), (int) $data['credits'], $data['note']);
                Notification::make()->title(__('Job credits updated'))->success()->send();
            });
    }
}
