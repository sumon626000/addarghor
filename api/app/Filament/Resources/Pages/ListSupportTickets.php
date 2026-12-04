<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\SupportTicketsResource;
use Filament\Resources\Pages\ListRecords;

class ListSupportTickets extends ListRecords
{
    protected static string $resource = SupportTicketsResource::class;
}
