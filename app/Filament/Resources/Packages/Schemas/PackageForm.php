<?php

namespace App\Filament\Resources\Packages\Schemas;

use App\Models\Package;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PackageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Select::make('category_id')
                    ->label('Category')
                    ->relationship(
                        name: 'category',
                        titleAttribute: 'name'
                    )
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('title')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (string $state, callable $set) => $set('slug', Str::slug($state))),

                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true),

                TextInput::make('destination')
                    ->required(),

                Select::make('stars')
                    ->label('Hotel Stars')
                    ->options([
                        1 => '1 ⭐',
                        2 => '2 ⭐⭐',
                        3 => '3 ⭐⭐⭐',
                        4 => '4 ⭐⭐⭐⭐',
                        5 => '5 ⭐⭐⭐⭐⭐',
                    ]),

                FileUpload::make('image_path')
                    ->label('Main Image')
                    ->image()
                    ->required(),

                FileUpload::make('gallery')
                    ->label('Gallery Images')
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->columnSpanFull(),

                TextInput::make('price')
                    ->numeric()
                    ->required(),

                Select::make('price_type')
                    ->options([
                        'per_person' => 'Per Person',
                        'per_night' => 'Per Night',
                    ])
                    ->required(),

                TextInput::make('duration_text'),

                Repeater::make('schedules')
                    ->label('Recurring Trip Dates')
                    ->schema([
                        Select::make('day')
                            ->label('Recurring Day')
                            ->options(Package::DAY_LABELS)
                            ->required(),

                        TextInput::make('duration_text')
                            ->label('Duration for this date')
                            ->placeholder('e.g. 4 Days / 3 Nights')
                            ->required(),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->addActionLabel('Add recurring date'),

                Repeater::make('room_types')
                    ->label('Room Types')
                    ->schema([
                        TextInput::make('name')
                            ->label('Room Type Name')
                            ->placeholder('e.g. Standard Room - Pool View')
                            ->required(),

                        TextInput::make('extra_price')
                            ->label('Extra Price per Person / Night (EGP)')
                            ->numeric()
                            ->default(0)
                            ->helperText('Leave as 0 if included in the base price'),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->addActionLabel('Add room type'),

                Textarea::make('description')
                    ->label('Short Description')
                    ->required()
                    ->columnSpanFull(),

                Repeater::make('itinerary')
                    ->label('Trip Itinerary (shown as tabs)')
                    ->schema([
                        TextInput::make('day_label')
                            ->label('Day Label')
                            ->placeholder('e.g. اليوم الأول')
                            ->required(),

                        Textarea::make('details')
                            ->label('Day Details')
                            ->required(),
                    ])
                    ->columns(1)
                    ->columnSpanFull()
                    ->addActionLabel('Add day'),

                Repeater::make('accommodations')
                    ->label('Accommodation (shown as tabs)')
                    ->schema([
                        TextInput::make('title')
                            ->label('Title')
                            ->placeholder('e.g. الإقامة الأساسية')
                            ->required(),

                        Textarea::make('details')
                            ->label('Details')
                            ->required(),
                    ])
                    ->columns(1)
                    ->columnSpanFull()
                    ->addActionLabel('Add accommodation option'),

                Toggle::make('is_featured')
                    ->label('Show in Featured Packages on the homepage')
                    ->default(true),

                Toggle::make('has_aqua_park')
                    ->label('Aqua Park'),

                Toggle::make('is_all_inclusive')
                    ->label('All Inclusive'),

                Toggle::make('is_beachfront')
                    ->label('Beachfront (First Row)'),

                Toggle::make('is_kids_friendly')
                    ->label('Kids Friendly'),

                Toggle::make('is_day_use')
                    ->label('Day Use Available'),

            ]);
    }
}
