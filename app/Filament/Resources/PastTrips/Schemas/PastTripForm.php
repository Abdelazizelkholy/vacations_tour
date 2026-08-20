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
                                    ->rows(6)
                                    ->placeholder("اكتب كل نقطة أو حدث في سطر جديد (اضغط Enter)، بدل ما تحط كل حاجة في سطر واحد.\nمثال:\nيوم وصول ممتاز واستقبال حافي\nزيارة قلعة شالي والغروب من فطناس\nالأكلات: عيش، أرز، خضار، سلطة فراخ")
                                    ->helperText('اكتب كل نقطة في سطر منفصل — النقط اللي فيها أكل أو عناصر متعددة اكتبها بفاصل "+" وهتتحول لشكل منسق تلقائي.'),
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
                                    ->rows(6)
                                    ->helperText('Write each point on its own line. Lines with a "+" separator (e.g. a menu) render as a tag list automatically.'),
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
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                    ->helperText('HEIC (iPhone) photos aren\'t supported — convert to JPEG first.')
                    ->required(),

                FileUpload::make('gallery')
                    ->label('Gallery Photos & Videos')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/*'])
                    ->helperText('Images must be JPEG, PNG, WEBP or GIF — HEIC (iPhone) photos aren\'t supported, convert them first.')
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
