<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([

                TextInput::make('name')
                    ->label('Customer Name')
                    ->required(),

                FileUpload::make('photo')
                    ->label('Photo')
                    ->image()
                    ->helperText('Optional. Falls back to a generic avatar icon when left empty.'),

                Tabs::make('Translations')
                    ->columnSpanFull()
                    ->tabs([

                        Tab::make('العربية')
                            ->schema([
                                Textarea::make('review.ar')
                                    ->label('Review (Arabic)')
                                    ->required()
                                    ->rows(4),
                            ]),

                        Tab::make('English')
                            ->schema([
                                Textarea::make('review.en')
                                    ->label('Review (English)')
                                    ->rows(4),
                            ]),

                    ]),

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
