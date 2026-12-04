<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\LibraryBookResource;
use Filament\Resources\Pages\ListRecords;

class ListLibraryBooks extends ListRecords
{
    protected static string $resource = LibraryBookResource::class;

    protected function getHeaderActions(): array
    {
        return [LibraryBookResource::createAction()];
    }
}
