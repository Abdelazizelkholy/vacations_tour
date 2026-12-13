<?php

namespace App\Filament\Resources\Packages\Schemas;

use App\Models\Category;
use App\Models\PackageDeparture;
use App\Models\PackageExtra;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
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

                TextInput::make('price')
                    ->numeric()
                    ->required()
                    ->helperText('Used when the package has no hotels. When hotels are added below, each hotel\'s own price is used instead.'),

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

                Repeater::make('hotels')
                    ->label('Hotels')
                    ->helperText('Each hotel has its own price and photos. The customer picks a hotel when booking; the card shows the cheapest hotel as the "starting from" price.')
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->schema([
                        TextInput::make('name.ar')
                            ->label('Hotel Name (Arabic)')
                            ->required(),

                        TextInput::make('name.en')
                            ->label('Hotel Name (English)'),

                        Select::make('stars')
                            ->label('Hotel Stars')
                            ->options([
                                1 => '1 ⭐',
                                2 => '2 ⭐⭐',
                                3 => '3 ⭐⭐⭐',
                                4 => '4 ⭐⭐⭐⭐',
                                5 => '5 ⭐⭐⭐⭐⭐',
                            ]),

                        TextInput::make('price')
                            ->label(fn (callable $get) => $get('../../price_type') === 'per_night' ? 'Price per Person / Night — Double/Triple (EGP)' : 'Price per Person — Double/Triple (EGP)')
                            ->numeric()
                            ->minValue(0)
                            ->required(),

                        TextInput::make('single_price')
                            ->label('Single Room Price per Person (EGP)')
                            ->helperText('Leave empty if single rooms aren\'t offered.')
                            ->numeric()
                            ->minValue(0),

                        Repeater::make('seasons')
                            ->label('Seasonal Prices')
                            ->helperText('Prices by trip date. Once you add any period, the hotel can only be booked for trips leaving inside one of these periods — dates outside them show the hotel as unavailable. Leave empty to use the prices above for every date.')
                            ->schema([
                                DatePicker::make('from')
                                    ->label('From')
                                    ->required(),

                                DatePicker::make('to')
                                    ->label('To')
                                    ->afterOrEqual('from')
                                    ->required(),

                                TextInput::make('price')
                                    ->label('Double/Triple per Person')
                                    ->numeric()
                                    ->minValue(0)
                                    ->required(fn (callable $get) => $get('available') !== false),

                                TextInput::make('single_price')
                                    ->label('Single per Person')
                                    ->helperText('Empty = no single rooms in this period.')
                                    ->numeric()
                                    ->minValue(0),

                                Toggle::make('available')
                                    ->label('Available')
                                    ->default(true)
                                    ->inline(false),
                            ])
                            ->columns(5)
                            ->columnSpanFull()
                            ->collapsible()
                            ->itemLabel(fn (array $state) => trim(($state['from'] ?? '').' → '.($state['to'] ?? '')))
                            ->addActionLabel('Add price period'),

                        Textarea::make('description.ar')
                            ->label('Description (Arabic)'),

                        Textarea::make('description.en')
                            ->label('Description (English)'),

                        static::roomTypesRepeater()
                            ->label('Room Upgrades for this hotel'),

                        FileUpload::make('gallery')
                            ->label('Hotel Photos & Videos')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'video/*'])
                            ->helperText('Images must be JPEG, PNG, WEBP or GIF — HEIC (iPhone) photos aren\'t supported, convert them first.')
                            ->maxSize(512000)
                            ->multiple()
                            ->reorderable()
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsible()
                    ->itemLabel(fn (array $state) => $state['name']['ar'] ?? null)
                    ->addActionLabel('Add hotel'),

                Repeater::make('extras')
                    ->label('Extras')
                    ->helperText('Optional add-ons the customer can tick when booking. Their price is added on top of the hotel price.')
                    ->relationship()
                    ->orderColumn('sort_order')
                    ->schema([
                        TextInput::make('title.ar')
                            ->label('Title (Arabic)')
                            ->required(),

                        TextInput::make('title.en')
                            ->label('Title (English)'),

                        Textarea::make('description.ar')
                            ->label('Description (Arabic)'),

                        Textarea::make('description.en')
                            ->label('Description (English)'),

                        TextInput::make('price')
                            ->label('Price (EGP)')
                            ->numeric()
                            ->minValue(0)
                            ->required(),

                        Select::make('charge_type')
                            ->label('Charged')
                            ->options([
                                PackageExtra::CHARGE_PER_BOOKING => 'Once per booking',
                                PackageExtra::CHARGE_PER_PERSON => 'Per person (adults + children)',
                            ])
                            ->default(PackageExtra::CHARGE_PER_BOOKING)
                            ->required(),

                        FileUpload::make('image')
                            ->label('Image')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                            ->helperText('HEIC (iPhone) photos aren\'t supported — convert to JPEG first.')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsible()
                    ->itemLabel(fn (array $state) => $state['title']['ar'] ?? null)
                    ->addActionLabel('Add extra'),

                Repeater::make('departures')
                    ->label('Trip Dates & Seats')
                    ->helperText('Every booking on a date uses up seats (adults + children). Cancelled bookings free their seats again. A date shows as "Sold Out" once no seats are left.')
                    ->relationship()
                    ->schema([
                        DatePicker::make('departure_date')
                            ->label('Departure Date')
                            ->required(),

                        DatePicker::make('return_date')
                            ->label('Return Date')
                            ->afterOrEqual('departure_date'),

                        TextInput::make('seats')
                            ->label('Total Seats')
                            ->numeric()
                            ->integer()
                            ->minValue(fn (?PackageDeparture $record) => max(1, $record?->bookedSeats() ?? 0))
                            ->validationMessages(['min' => 'Can\'t be less than the seats already booked on this date.'])
                            ->required(),

                        TextEntry::make('seats_status')
                            ->label('Booked / Remaining')
                            ->state(fn (?PackageDeparture $record) => $record
                                ? $record->bookedSeats() . ' booked / ' . ($record->isSoldOut() ? 'SOLD OUT' : $record->remainingSeats() . ' left')
                                : '—'),
                    ])
                    ->columns(4)
                    ->columnSpanFull()
                    ->addActionLabel('Add trip date'),

                static::roomTypesRepeater()
                    ->label('Room Types (packages without hotels only)')
                    ->helperText('Once the package has hotels, room upgrades are set per hotel (inside each hotel above) and this list is hidden and ignored.')
                    ->visible(fn (callable $get) => empty($get('hotels'))),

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

    /**
     * Room upgrade options ({name: {ar, en}, extra_price}) — used per hotel,
     * and at package level for packages without hotels.
     */
    private static function roomTypesRepeater(): Repeater
    {
        return Repeater::make('room_types')
            ->schema([
                TextInput::make('name.ar')
                    ->label('Room Type Name (Arabic)')
                    ->required(),

                TextInput::make('name.en')
                    ->label('Room Type Name (English)'),

                TextInput::make('extra_price')
                    ->label('Upgrade Price per Night (EGP)')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->helperText('× number of nights. 0 = included in the base price.'),

                Toggle::make('per_person')
                    ->label('Charged per adult')
                    ->helperText('Off = once per booking (per room).')
                    ->default(false)
                    ->inline(false),
            ])
            ->columns(4)
            ->columnSpanFull()
            ->addActionLabel('Add room type');
    }
}
