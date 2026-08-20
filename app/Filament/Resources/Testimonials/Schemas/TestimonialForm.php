<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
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
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                    ->helperText('Optional. Falls back to a generic avatar icon when left empty. Ignored if a video is uploaded below. HEIC (iPhone) photos aren\'t supported — convert to JPEG first.'),

                FileUpload::make('video')
                    ->label('Video Testimonial')
                    ->acceptedFileTypes(['video/*'])
                    ->maxSize(512000)
                    ->helperText('Optional. If set, the card shows this video instead of the photo.'),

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

                Select::make('rating')
                    ->label('Star Rating')
                    ->options([
                        5 => '5',
                        4 => '4',
                        3 => '3',
                        2 => '2',
                        1 => '1',
                    ]),

                Select::make('category')
                    ->label('Review Type')
                    ->options([
                        'hotel' => 'Hotel Review',
                        'group_trip' => 'Group Trip Review',
                    ])
                    ->helperText('Optional. Used to group reviews on the public site.'),

                TextInput::make('source_url')
                    ->label('Review Source Link')
                    ->url()
                    ->placeholder('https://www.google.com/maps/.../reviews')
                    ->helperText('Optional. Link to the original Google/Facebook review.'),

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
