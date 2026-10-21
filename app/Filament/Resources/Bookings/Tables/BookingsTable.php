<?php

namespace App\Filament\Resources\Bookings\Tables;

use App\Models\Booking;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                TextColumn::make('package.title')
                    ->formatStateUsing(fn ($state) => t($state)),

                TextColumn::make('customer_name')
                    ->searchable(),

                TextColumn::make('phone_number'),

                TextColumn::make('hotel.name')
                    ->label('Hotel')
                    ->formatStateUsing(fn ($state) => t($state))
                    ->placeholder('—'),

                TextColumn::make('travellers')
                    ->label('Seats')
                    ->state(fn (Booking $record) => Booking::travellersCount($record->adults_count, $record->children_count)),

                TextColumn::make('room_type')
                    ->label('Room Type')
                    ->placeholder('—'),

                TextColumn::make('trip_date')
                    ->label('Trip Date')
                    ->date()
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('estimated_total')
                    ->label('Est. Total')
                    ->money('EGP')
                    ->placeholder('—')
                    ->sortable(),

                TextColumn::make('status')
                    ->badge(),

                TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'paid' => 'success',
                        'failed' => 'danger',
                        'pending' => 'warning',
                        default => 'gray',
                    }),

                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),

            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'contacted' => 'Contacted',
                        'confirmed' => 'Confirmed',
                        'cancelled' => 'Cancelled',
                    ]),

                SelectFilter::make('payment_status')
                    ->label('Payment')
                    ->options([
                        'unpaid' => 'Unpaid',
                        'pending' => 'Pending',
                        'paid' => 'Paid',
                        'failed' => 'Failed',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
