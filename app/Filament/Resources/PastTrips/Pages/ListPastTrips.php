<?php

namespace App\Filament\Resources\PastTrips\Pages;

use App\Filament\Resources\PastTrips\PastTripResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPastTrips extends ListRecords
{
    protected static string $resource = PastTripResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
