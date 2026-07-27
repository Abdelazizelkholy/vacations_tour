<?php

namespace App\Filament\Resources\Contacts\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ContactsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),

                TextColumn::make('phone'),

                TextColumn::make('email')
                    ->searchable(),

                TextColumn::make('message')
                    ->limit(40),

                IconColumn::make('is_read')
                    ->boolean(),

                TextColumn::make('created_at')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TernaryFilter::make('is_read'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
