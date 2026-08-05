<?php

namespace App\Filament\Resources\PastTrips\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PastTripForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                Tabs::make('Translations')
                    ->columnSpanFull()
                    ->tabs([

                        Tab::make('العربية')
                            ->schema([
                                TextInput::make('destination.ar')
                                    ->label('Destination (Arabic)')
                                    ->required(),

                                TextInput::make('tag.ar')
                                    ->label('Tag (Arabic)')
                                    ->placeholder('e.g. الأكثر طلبًا'),

                                Textarea::make('story.ar')
                                    ->label('Trip Story (Arabic)')
                                    ->rows(3)
                                    ->placeholder('2-3 sentences telling the story of this trip'),
                            ]),

                        Tab::make('English')
                            ->schema([
                                TextInput::make('destination.en')
                                    ->label('Destination (English)')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (?string $state, callable $set) => filled($state) ? $set('slug', Str::slug($state)) : null),

                                TextInput::make('tag.en')
                                    ->label('Tag (English)')
                                    ->placeholder('e.g. Most Popular'),

                                Textarea::make('story.en')
                                    ->label('Trip Story (English)')
                                    ->rows(3),
                            ]),

                    ]),

                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true),

                DatePicker::make('trip_date')
                    ->label('Trip Date')
                    ->required(),

                TextInput::make('participants_count')
                    ->label('Number of Participants')
                    ->numeric(),

                FileUpload::make('image')
                    ->label('Main Photo')
                    ->image()
                    ->required(),

                FileUpload::make('gallery')
                    ->label('Gallery Photos & Videos')
                    ->acceptedFileTypes(['image/*', 'video/*'])
                    ->maxSize(512000)
                    ->multiple()
                    ->reorderable()
                    ->columnSpanFull(),

                TextInput::make('sort_order')
                    ->label('Display Order')
                    ->numeric()
                    ->default(0)
                    ->helperText('Lower numbers show first.'),

                Toggle::make('is_active')
                    ->label('Show on the public site')
                    ->default(true),

            ]);
    }
}
