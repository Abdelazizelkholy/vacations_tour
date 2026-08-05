<?php

namespace App\Filament\Resources\PastTrips\Pages;

use App\Filament\Resources\PastTrips\PastTripResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPastTrip extends EditRecord
{
    protected static string $resource = PastTripResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
