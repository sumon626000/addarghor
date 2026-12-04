<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\HelpArticlesResource;
use Filament\Resources\Pages\ListRecords;

class ListHelpArticles extends ListRecords
{
    protected static string $resource = HelpArticlesResource::class;

    protected function getHeaderActions(): array
    {
        return [HelpArticlesResource::createAction()];
    }
}
