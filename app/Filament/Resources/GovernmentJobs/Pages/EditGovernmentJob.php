<?php

namespace App\Filament\Resources\GovernmentJobs\Pages;

use App\Actions\Job\SaveGovernmentJob;
use App\Filament\Resources\GovernmentJobs\GovernmentJobResource;
use App\Models\Job;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/** @property Job $record */
class EditGovernmentJob extends EditRecord
{
    protected static string $resource = GovernmentJobResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return SaveGovernmentJob::toForm($this->record);
    }

    /** @param  array<string, mixed>  $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Job $record */
        return GovernmentJobResource::save($record, $data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')->label(__('View on ROKZ'))->icon(Heroicon::OutlinedEye)->color('gray')
                ->url(fn () => route('jobs.show', $this->record->slug))->openUrlInNewTab(),
        ];
    }
}
