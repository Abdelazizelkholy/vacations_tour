<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Models\Booking;
use App\Models\Package;
use App\Models\PackageDeparture;
use App\Models\PackageHotel;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use App\Support\PaymentOptions;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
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

                Select::make('package_hotel_id')
                    ->label('Hotel')
                    ->relationship(name: 'hotel')
                    ->getOptionLabelFromRecordUsing(fn (PackageHotel $record) => t($record->name))
                    ->placeholder('—')
                    ->disabled(),

                Select::make('package_departure_id')
                    ->label('Trip Date')
                    ->relationship(name: 'departure')
                    ->getOptionLabelFromRecordUsing(fn (PackageDeparture $record) => $record->departure_date->format('Y-m-d')
                        . ($record->return_date ? ' → ' . $record->return_date->format('Y-m-d') : ''))
                    ->placeholder('—')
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

                Textarea::make('extras')
                    ->label('Extras')
                    ->disabled()
                    ->dehydrated(false)
                    ->formatStateUsing(fn (?array $state) => $state
                        ? collect($state)->map(fn ($extra) => t($extra['title'] ?? null) . ' — ' . number_format($extra['total'] ?? 0) . ' EGP')->implode("\n")
                        : '—')
                    ->columnSpanFull(),

                TextInput::make('estimated_total')
                    ->label('Estimated Total (EGP)')
                    ->disabled(),

                Select::make('payment_method')
                    ->label('Payment Method')
                    ->options(PaymentOptions::LABELS)
                    ->placeholder('—')
                    ->disabled(),

                Select::make('payment_status')
                    ->label('Payment Status')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'pending' => 'Pending (receipt uploaded / awaiting Paymob)',
                        'paid' => 'Paid',
                        'failed' => 'Failed',
                    ])
                    ->helperText('For InstaPay / bank transfer: check the receipt, then set to "Paid".')
                    ->required(),

                TextEntry::make('payment_receipt')
                    ->label('Transfer Receipt')
                    ->state(fn (?Booking $record) => $record?->payment_receipt
                        ? 'View receipt (uploaded ' . $record->receipt_uploaded_at?->diffForHumans() . ')'
                        : 'No receipt uploaded')
                    ->url(fn (?Booking $record) => $record?->payment_receipt ? route('admin.bookings.receipt', $record) : null)
                    ->openUrlInNewTab()
                    ->color(fn (?Booking $record) => $record?->payment_receipt ? 'primary' : 'gray')
                    ->visible(fn (?Booking $record) => PaymentOptions::isManual($record?->payment_method)),

                Textarea::make('notes')
                    ->label('Customer Notes')
                    ->disabled()
                    ->columnSpanFull(),

                Select::make('status')
                    ->helperText('Cancelling a booking frees its seats on the trip date.')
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
