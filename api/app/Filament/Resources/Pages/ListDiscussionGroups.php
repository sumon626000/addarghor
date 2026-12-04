<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\DiscussionGroupResource;
use Filament\Resources\Pages\ListRecords;

class ListDiscussionGroups extends ListRecords
{
    protected static string $resource = DiscussionGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [DiscussionGroupResource::createAction()];
    }
}
