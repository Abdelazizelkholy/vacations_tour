<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Models\Package;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Select::make('package_id')
                    ->relationship(name: 'package')
                    ->getOptionLabelFromRecordUsing(fn (Package $record) => t($record->title))
                    ->disabled(),

                TextInput::make('customer_name')
                    ->disabled(),

                TextInput::make('phone_number')
                    ->tel()
                    ->disabled(),

                TextInput::make('email')
                    ->disabled(),

                TextInput::make('room_type')
                    ->label('Requested Room Type')
                    ->disabled(),

                DatePicker::make('trip_date')
                    ->label('Preferred Trip Date')
                    ->disabled(),

                TextInput::make('rooms_count')
                    ->label('Rooms')
                    ->disabled(),

                TextInput::make('adults_count')
                    ->label('Adults')
                    ->disabled(),

                TextInput::make('children_count')
                    ->label('Children')
                    ->disabled(),

                TextInput::make('children_ages')
                    ->label('Children Ages')
                    ->disabled()
                    ->dehydrated(false)
                    ->formatStateUsing(fn (?array $state) => $state ? implode(', ', $state) : '—'),

                TextInput::make('estimated_total')
                    ->label('Estimated Total (EGP)')
                    ->disabled(),

                TextInput::make('payment_status')
                    ->label('Online Payment Status')
                    ->disabled(),

                Textarea::make('notes')
                    ->label('Customer Notes')
                    ->disabled()
                    ->columnSpanFull(),

                Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'contacted' => 'Contacted',
                        'confirmed' => 'Confirmed',
                        'cancelled' => 'Cancelled',
                    ])
                    ->required(),

                Textarea::make('admin_notes')
                    ->label('Admin Notes')
                    ->columnSpanFull(),

            ]);
    }
}
