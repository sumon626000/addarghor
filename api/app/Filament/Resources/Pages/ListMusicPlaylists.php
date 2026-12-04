<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\MusicPlaylistsResource;
use Filament\Resources\Pages\ListRecords;

class ListMusicPlaylists extends ListRecords
{
    protected static string $resource = MusicPlaylistsResource::class;

    protected function getHeaderActions(): array
    {
        return [MusicPlaylistsResource::createAction()];
    }
}
