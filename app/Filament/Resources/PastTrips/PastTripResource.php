<?php

namespace App\Filament\Resources\PastTrips;

use App\Filament\Resources\PastTrips\Pages\CreatePastTrip;
use App\Filament\Resources\PastTrips\Pages\EditPastTrip;
use App\Filament\Resources\PastTrips\Pages\ListPastTrips;
use App\Filament\Resources\PastTrips\Schemas\PastTripForm;
use App\Filament\Resources\PastTrips\Tables\PastTripsTable;
use App\Models\PastTrip;
use BackedEnum;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PastTripResource extends Resource
{
    protected static ?string $model = PastTrip::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCamera;

    protected static ?string $recordTitleAttribute = 'destination';

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record ? t($record->destination) : static::getModelLabel();
    }

    public static function form(Schema $schema): Schema
    {
        return PastTripForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PastTripsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPastTrips::route('/'),
            'create' => CreatePastTrip::route('/create'),
            'edit' => EditPastTrip::route('/{record}/edit'),
        ];
    }
}
