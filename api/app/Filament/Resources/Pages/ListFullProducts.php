<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\FullStoreResource;
use Filament\Resources\Pages\ListRecords;

class ListFullProducts extends ListRecords
{
    protected static string $resource = FullStoreResource::class;

    protected function getHeaderActions(): array
    {
        return [FullStoreResource::createAction()];
    }
}
