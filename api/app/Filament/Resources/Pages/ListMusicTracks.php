<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\MusicTracksResource;
use Filament\Resources\Pages\ListRecords;

class ListMusicTracks extends ListRecords
{
    protected static string $resource = MusicTracksResource::class;

    protected function getHeaderActions(): array
    {
        return [MusicTracksResource::createAction()];
    }
}
