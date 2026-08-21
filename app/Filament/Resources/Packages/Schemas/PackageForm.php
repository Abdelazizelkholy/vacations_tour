<?php

namespace App\Filament\Resources\Packages\Schemas;

use App\Models\Category;
use App\Models\Package;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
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
                    ->relationship(name: 'category', modifyQueryUsing: fn ($query) => $query->normal())
                    ->getOptionLabelFromRecordUsing(fn (Category $record) => t($record->name))
                    ->searchable()
                    ->preload()
                    ->required(),

                Tabs::make('Translations')
                    ->columnSpanFull()
                    ->tabs([

                        Tab::make('العربية')
                            ->schema([
                                TextInput::make('title.ar')
                                    ->label('Title (Arabic)')
                                    ->required(),

                                TextInput::make('destination.ar')
                                    ->label('Destination (Arabic)')
                                    ->required(),

                                TextInput::make('duration_text.ar')
                                    ->label('Duration Text (Arabic)')
                                    ->placeholder('e.g. 4 أيام / 3 ليالي'),

                                Textarea::make('description.ar')
                                    ->label('Short Description (Arabic)')
                                    ->required(),

                                Textarea::make('child_policy_note.ar')
                                    ->label('Child Policy Note (Arabic)')
                                    ->placeholder('e.g. الأطفال أقل من 6 سنوات مجانًا، من 6 لـ 12 سنة يدفعوا نص السعر')
                                    ->helperText('Shown to customers alongside the child age inputs when booking.'),
                            ]),

                        Tab::make('English')
                            ->schema([
                                TextInput::make('title.en')
                                    ->label('Title (English)')
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (?string $state, callable $set) => filled($state) ? $set('slug', Str::slug($state)) : null),

                                TextInput::make('destination.en')
                                    ->label('Destination (English)'),

                                TextInput::make('duration_text.en')
                                    ->label('Duration Text (English)')
                                    ->placeholder('e.g. 4 Days / 3 Nights'),

                                Textarea::make('description.en')
                                    ->label('Short Description (English)'),

                                Textarea::make('child_policy_note.en')
                                    ->label('Child Policy Note (English)'),
                            ]),

                    ]),

                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true),

                Select::make('stars')
                    ->label('Hotel Stars')
                    ->options([
                        1 => '1 ⭐',
                        2 => '2 ⭐⭐',
                        3 => '3 ⭐⭐⭐',
                        4 => '4 ⭐⭐⭐⭐',
                        5 => '5 ⭐⭐⭐⭐⭐',
                    ]),

                Select::make('rating')
                    ->label('Guest Rating (0-5)')
                    ->options([
                        1 => '1',
                        2 => '2',
                        3 => '3',
                        4 => '4',
                        5 => '5',
                    ])
                    ->helperText('Shown on the package card next to the review count'),

                TextInput::make('review_count')
                    ->label('Number of Reviews')
                    ->numeric()
                    ->minValue(0),

                FileUpload::make('image_path')
                    ->label('Main Image')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                    ->helperText('JPEG, PNG, WEBP or GIF only. iPhone HEIC photos aren\'t supported — convert first, or set your iPhone to Settings → Camera → Formats → "Most Compatible" to save future photos as JPEG.')
                    ->required(),

                FileUpload::make('gallery')
                    ->label('Gallery Images & Videos')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/*'])
                    ->helperText('Images must be JPEG, PNG, WEBP or GIF — HEIC (iPhone) photos aren\'t supported, convert them first.')
                    ->maxSize(512000)
                    ->multiple()
                    ->reorderable()
                    ->columnSpanFull(),

                FileUpload::make('hotel_gallery')
                    ->label('Hotel Photos & Videos')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/*'])
                    ->helperText('Shown in the "Hotel Photos" section on the package page. Images must be JPEG, PNG, WEBP or GIF — HEIC (iPhone) photos aren\'t supported, convert them first.')
                    ->maxSize(512000)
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
                    ->live()
                    ->required(),

                TextInput::make('nights')
                    ->label('Number of Nights')
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->required()
                    ->helperText('Used to calculate room upgrade costs (charged per night, once per booking). Also multiplies the base price when Price Type is "Per Night".'),

                Repeater::make('child_pricing_tiers')
                    ->label('Child Pricing Policy')
                    ->helperText('Evaluated by age, smallest "Up To Age" first. A child older than every tier here pays the full adult rate.')
                    ->schema([
                        TextInput::make('max_age')
                            ->label('Up To Age')
                            ->numeric()
                            ->step(0.01)
                            ->minValue(0)
                            ->helperText('Use decimals for an exclusive cutoff, e.g. 5.99 so age 6 falls into the next tier instead of this one.')
                            ->required(),

                        Select::make('charge_type')
                            ->label('Charge')
                            ->options([
                                'free' => 'Free',
                                'percentage' => '% of adult price',
                                'fixed' => 'Fixed amount (EGP)',
                            ])
                            ->default('free')
                            ->live()
                            ->required(),

                        TextInput::make('charge_value')
                            ->label('Value')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->suffix(fn (callable $get) => match ($get('charge_type')) {
                                'percentage' => '%',
                                'fixed' => 'EGP',
                                default => null,
                            })
                            ->helperText(fn (callable $get) => match ($get('charge_type')) {
                                'percentage' => 'e.g. 50 = half the adult price, 100 = full price',
                                'fixed' => 'Flat amount the child pays, regardless of the adult price',
                                default => null,
                            })
                            ->visible(fn (callable $get) => $get('charge_type') !== 'free'),
                    ])
                    ->columns(3)
                    ->columnSpanFull()
                    ->addActionLabel('Add child age tier'),

                Repeater::make('schedules')
                    ->label('Recurring Trip Dates')
                    ->schema([
                        Select::make('day')
                            ->label('Recurring Day')
                            ->options(array_map(fn ($labels) => t($labels), Package::DAY_LABELS))
                            ->required(),

                        TextInput::make('duration_text.ar')
                            ->label('Duration (Arabic)')
                            ->placeholder('e.g. 4 أيام / 3 ليالي')
                            ->required(),

                        TextInput::make('duration_text.en')
                            ->label('Duration (English)')
                            ->placeholder('e.g. 4 Days / 3 Nights'),
                    ])
                    ->columns(3)
                    ->columnSpanFull()
                    ->addActionLabel('Add recurring date'),

                Repeater::make('room_types')
                    ->label('Room Types')
                    ->schema([
                        TextInput::make('name.ar')
                            ->label('Room Type Name (Arabic)')
                            ->required(),

                        TextInput::make('name.en')
                            ->label('Room Type Name (English)'),

                        TextInput::make('extra_price')
                            ->label('Extra Price per Person / Night (EGP)')
                            ->numeric()
                            ->default(0)
                            ->helperText('Leave as 0 if included in the base price'),
                    ])
                    ->columns(3)
                    ->columnSpanFull()
                    ->addActionLabel('Add room type'),

                Repeater::make('itinerary')
                    ->label('Trip Itinerary (shown as tabs)')
                    ->schema([
                        TextInput::make('day_label.ar')
                            ->label('Day Label (Arabic)')
                            ->placeholder('e.g. اليوم الأول')
                            ->required(),

                        TextInput::make('day_label.en')
                            ->label('Day Label (English)')
                            ->placeholder('e.g. Day 1'),

                        TextInput::make('day_title.ar')
                            ->label('Day Title (Arabic)')
                            ->placeholder('e.g. الوصول والترحيب النوبي'),

                        TextInput::make('day_title.en')
                            ->label('Day Title (English)')
                            ->placeholder('e.g. Arrival & Nubian Welcome'),

                        FileUpload::make('image')
                            ->label('Day Image')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                            ->helperText('HEIC (iPhone) photos aren\'t supported — convert to JPEG first.')
                            ->columnSpanFull(),

                        Textarea::make('details.ar')
                            ->label('Day Details (Arabic)')
                            ->rows(6)
                            ->placeholder("اكتب كل نشاط أو حدث في سطر جديد (اضغط Enter)، بدل ما تحط كل حاجة في سطر واحد.\nمثال:\nالوصول لسيوة والتحرك للفندق\nزيارة قلعة شالي\nالتوجه لجزيرة فطناس لمشاهدة الغروب\nالأكلات: عيش + أرز + خضار + سلطة فراخ")
                            ->helperText('اكتب كل نقطة في سطر منفصل — النقط اللي فيها عناصر متعددة (زي الأكل) اكتبها بفاصل "+" وهتتحول لشكل منسق تلقائي.')
                            ->required()
                            ->columnSpanFull(),

                        Textarea::make('details.en')
                            ->label('Day Details (English)')
                            ->rows(6)
                            ->helperText('Write each activity on its own line. Lines with a "+" separator (e.g. a menu) render as a tag list automatically.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->addActionLabel('Add day'),

                Repeater::make('accommodations')
                    ->label('Accommodation (shown as tabs)')
                    ->schema([
                        TextInput::make('title.ar')
                            ->label('Title (Arabic)')
                            ->placeholder('e.g. الإقامة الأساسية')
                            ->required(),

                        TextInput::make('title.en')
                            ->label('Title (English)'),

                        Textarea::make('details.ar')
                            ->label('Details (Arabic)')
                            ->required(),

                        Textarea::make('details.en')
                            ->label('Details (English)'),
                    ])
                    ->columns(2)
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
