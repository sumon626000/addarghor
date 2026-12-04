<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\FullCouponsResource;
use Filament\Resources\Pages\ListRecords;

class ListFullCoupons extends ListRecords
{
    protected static string $resource = FullCouponsResource::class;

    protected function getHeaderActions(): array
    {
        return [FullCouponsResource::createAction()];
    }
}
