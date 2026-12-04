<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\CommunityContentResource;
use Filament\Resources\Pages\ListRecords;

class ListCommunityContentRecords extends ListRecords
{
    protected static string $resource = CommunityContentResource::class;

    protected function getHeaderActions(): array
    {
        return [CommunityContentResource::createAction()];
    }
}
