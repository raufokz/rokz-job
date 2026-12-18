<?php

namespace App\Filament\Widgets;

use App\Enums\CompanyStatus;
use App\Enums\JobStatus;
use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Real counts only. Admins are not company-scoped, so no scope is lifted here. */
class ModerationQueueStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make(__('Jobs waiting for review'), Job::query()->where('status', JobStatus::PENDING)->count()),
            Stat::make(__('Companies waiting for review'), Company::query()->where('status', CompanyStatus::PENDING)->count()),
            Stat::make(__('Accounts'), User::query()->count()),
        ];
    }
}
