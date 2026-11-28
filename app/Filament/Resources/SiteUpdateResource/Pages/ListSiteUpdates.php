<?php

namespace App\Filament\Resources\SiteUpdateResource\Pages;

use App\Filament\Resources\SiteUpdateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSiteUpdates extends ListRecords
{
    protected static string $resource = SiteUpdateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
