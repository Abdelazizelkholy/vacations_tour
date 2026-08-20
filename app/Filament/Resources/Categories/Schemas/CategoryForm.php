<?php

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class CategoryForm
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
                                TextInput::make('name.ar')
                                    ->label('Name (Arabic)')
                                    ->required(),

                                Textarea::make('description.ar')
                                    ->label('Description (Arabic)'),
                            ]),

                        Tab::make('English')
                            ->schema([
                                TextInput::make('name.en')
                                    ->label('Name (English)'),

                                Textarea::make('description.en')
                                    ->label('Description (English)'),
                            ]),

                    ]),

                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true),

                FileUpload::make('image')
                    ->label('Category Image')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                    ->helperText('Shown in the homepage category slider. HEIC (iPhone) photos aren\'t supported — convert to JPEG first.'),

                Toggle::make('is_active')
                    ->label('Visible on the public site')
                    ->default(true),

            ]);
    }
}
