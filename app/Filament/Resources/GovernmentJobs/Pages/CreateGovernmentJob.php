<?php

namespace App\Filament\Resources\GovernmentJobs\Pages;

use App\Filament\Resources\GovernmentJobs\GovernmentJobResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateGovernmentJob extends CreateRecord
{
    protected static string $resource = GovernmentJobResource::class;

    /** @param  array<string, mixed>  $data */
    protected function handleRecordCreation(array $data): Model
    {
        return GovernmentJobResource::save(null, $data);
    }

    protected function getRedirectUrl(): string
    {
        return GovernmentJobResource::getUrl('index');
    }
}
