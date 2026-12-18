<?php

namespace App\Filament\Resources\Jobs\Pages;

use App\Enums\JobStatus;
use App\Filament\Resources\Jobs\Actions\JobModerationActions;
use App\Filament\Resources\Jobs\JobResource;
use App\Models\Job;
use Filament\Resources\Pages\ViewRecord;

class ViewJob extends ViewRecord
{
    protected static string $resource = JobResource::class;

    protected function getHeaderActions(): array
    {
        // A, R and C on this page.
        return JobModerationActions::all(withKeys: true);
    }

    public function getSubheading(): ?string
    {
        /** @var Job $job */
        $job = $this->getRecord();

        return $job->status === JobStatus::PENDING
            ? __('Shortcuts: A approve, R reject, C request changes')
            : null;
    }
}
