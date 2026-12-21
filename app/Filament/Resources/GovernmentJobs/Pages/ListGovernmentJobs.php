<?php

namespace App\Filament\Resources\GovernmentJobs\Pages;

use App\Filament\Resources\GovernmentJobs\GovernmentJobResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListGovernmentJobs extends ListRecords
{
    protected static string $resource = GovernmentJobResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('Add government job'))];
    }
}
