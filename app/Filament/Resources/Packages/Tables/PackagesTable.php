<?php

namespace App\Filament\Resources\Packages\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PackagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([

                ImageColumn::make('image_path'),

                TextColumn::make('category.name')
                    ->badge()
                    ->sortable()
                    ->searchable(),

                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('destination'),

                TextColumn::make('stars')
                    ->formatStateUsing(fn (?int $state) => $state ? str_repeat('⭐', $state) : '—'),

                TextColumn::make('price')
                    ->money('EGP')
                    ->sortable(),

                TextColumn::make('price_type')
                    ->badge(),

                IconColumn::make('is_featured')
                    ->boolean(),

                IconColumn::make('is_day_use')
                    ->label('Day Use')
                    ->boolean(),

            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name'),

                TernaryFilter::make('is_featured'),
                TernaryFilter::make('is_day_use'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
