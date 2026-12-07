<?php

namespace App\Filament\Resources\SeasonalThemeResource\Pages;

use App\Filament\Resources\SeasonalThemeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSeasonalThemes extends ListRecords
{
    protected static string $resource = SeasonalThemeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
