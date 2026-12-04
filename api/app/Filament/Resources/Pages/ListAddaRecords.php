<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\AddaResource;
use Filament\Resources\Pages\ListRecords;

class ListAddaRecords extends ListRecords
{
    protected static string $resource = AddaResource::class;

    protected function getHeaderActions(): array
    {
        return [AddaResource::createAction()];
    }
}
