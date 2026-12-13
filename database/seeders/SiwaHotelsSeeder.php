<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\PackageExtra;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Live Siwa hotels (seasonal double/triple + single prices per person for the
 * 4 days / 3 nights trip), optional extras and weekly Thursday departures —
 * from the "All Hotels" price sheet (Siwa tab).
 *
 * Re-running it syncs the package to this list: hotels/extras are matched by
 * Arabic name and updated, ones no longer listed are removed (bookings keep
 * their data, only lose the hotel link), and Thursday departures are added
 * for the next 13 weeks where missing.
 */
class SiwaHotelsSeeder extends Seeder
{
    private const IMAGES_DIR = 'hotels/siwa';

    private const NOTE_HIACE = 'الهاي إس بزيادة 1000 جنيه للفرد.';

    private const NOTE_HIACE_EN = 'Hi-Ace transport: +1,000 EGP per person.';

    public function run(): void
    {
        $package = Package::where('slug', 'siwa-oasis-trip-4-days')->first();

        if (! $package) {
            $this->command?->warn('Siwa package not found — run PackageSeeder first.');

            return;
        }

        $hotels = $this->hotels();

        $keptHotelIds = [];
        foreach ($hotels as $sortOrder => $hotel) {
            $keptHotelIds[] = $this->upsertByArabic($package->hotels(), 'name', $hotel + ['sort_order' => $sortOrder]);
        }
        $package->hotels()->whereNotIn('id', $keptHotelIds)->get()->each->delete();

        $keptExtraIds = [];
        foreach ($this->extras() as $sortOrder => $extra) {
            $keptExtraIds[] = $this->upsertByArabic($package->extras(), 'title', $extra + ['sort_order' => $sortOrder]);
        }
        $package->extras()->whereNotIn('id', $keptExtraIds)->get()->each->delete();

        // Room upgrades live on the hotels; the package price is only a fallback, kept at the cheapest hotel.
        $package->update(['room_types' => null, 'price' => min(array_column($hotels, 'price'))]);

        // Bus every Thursday 10 PM from Abdel Moneim Riad, back on Sunday (4 days / 3 nights).
        $firstThursday = today()->isThursday() ? today() : today()->next('thursday');
        foreach (range(0, 12) as $week) {
            $departure = $firstThursday->copy()->addWeeks($week);

            if ($package->departures()->whereDate('departure_date', $departure)->doesntExist()) {
                $package->departures()->create([
                    'departure_date' => $departure,
                    'return_date' => $departure->copy()->addDays(3),
                    'seats' => 50,
                ]);
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function hotels(): array
    {
        $hiace = fn (string $ar = '', string $en = '') => [
            'ar' => trim($ar."\n".self::NOTE_HIACE),
            'en' => trim($en."\n".self::NOTE_HIACE_EN),
        ];

        $luxuryAr = "مستوى خمس نجوم - ديزاين مغربي يطل على بحيرة سيوة.\nكل الغرف بحمام داخلي - تكييف سخن وبارد - كاتيل - ميني بار.\nحمام سباحة - بار وريسيبشن 24/7.\nخدمة ممتازة واهتمام كامل بالضيوف.\nالإقامة فطار وعشاء.";
        $luxuryEn = "Five-star level, Moroccan design overlooking Siwa Lake.\nAll rooms with en-suite bathroom, heating & A/C, kettle and minibar.\nSwimming pool, bar and 24/7 reception.\nExcellent, attentive service.\nHalf board (breakfast & dinner).";

        return [
            [
                'name' => ['ar' => 'نور الواحة', 'en' => 'Nour El Waha'],
                'stars' => 5,
                'description' => $hiace($luxuryAr."\nمتاح رأس السنة.", $luxuryEn."\nAvailable over New Year."),
                ...$this->prices(6000, 7600, [['2026-10-01', '2027-02-20', 6000, 7600]]),
                'gallery' => $this->gallery('nour-el-waha'),
            ],
            [
                'name' => ['ar' => 'دريم لودج', 'en' => 'Dream Lodge'],
                'description' => $hiace(
                    "موقع استراتيجي قريب من وسط البلد ومن جبل الموتى - أحد أهم المزارات السياحية في سيوة.\nحديقة مليئة بالورد والألوان والرسومات.\nحمام سباحة - مطعم - أنشطة ترفيهية مسائية.\nواي فاي طوال الوقت - غرف مكيفة بحمام داخلي.\nالإقامة فطار وعشاء.",
                    "Great location close to the town centre and the Mountain of the Dead, one of Siwa's top sights.\nA garden full of flowers, colours and murals.\nSwimming pool, restaurant and evening entertainment.\nWi-Fi throughout, air-conditioned rooms with en-suite bathrooms.\nHalf board (breakfast & dinner).",
                ),
                ...$this->prices(6000, 7600, [['2026-10-01', '2026-12-29', 6000, 7600]]),
                'gallery' => $this->gallery('dream-lodge'),
            ],
            [
                'name' => ['ar' => 'أغبنشال', 'en' => 'Agbenshal'],
                'description' => $hiace('الإقامة فطار وعشاء. غير متاح في الكريسماس ورأس السنة.', 'Half board (breakfast & dinner). Not available over Christmas & New Year.'),
                ...$this->prices(4900, 6500, [
                    ['2026-10-01', '2026-12-24', 4900, 6500],
                    ['2026-12-25', '2027-01-02', null, null, false],
                    ['2027-01-03', '2027-01-22', 4900, 6500],
                    ['2027-01-23', '2027-02-07', 5500, 7000],
                ]),
                'gallery' => $this->gallery('agbenshal'),
            ],
            [
                'name' => ['ar' => 'وزيدي ريزورت', 'en' => 'Wazidi Resort'],
                'stars' => 5,
                'description' => $hiace($luxuryAr."\nغير متاح رأس السنة.", $luxuryEn."\nNot available over New Year."),
                ...$this->prices(7700, 9700, [['2026-10-01', '2026-12-29', 7700, 9700]]),
                'gallery' => $this->gallery('wazidi-resort'),
            ],
            [
                'name' => ['ar' => 'كنوز شالي إيكولودج', 'en' => 'Kenoz Shali Ecolodge'],
                'description' => $hiace('الإقامة فطار وعشاء. متاح الكريسماس ورأس السنة.', 'Half board (breakfast & dinner). Available over Christmas & New Year.'),
                ...$this->prices(6600, 8400, [
                    ['2026-10-01', '2026-12-24', 6600, 8400],
                    ['2026-12-25', '2027-10-01', 7000, 8700],
                ]),
                'gallery' => $this->gallery('kenoz-shali'),
            ],
            [
                'name' => ['ar' => 'البابنشال إيكولودج', 'en' => 'Al Babenshal Eco Lodge'],
                'description' => $hiace('الإقامة فطار وعشاء. غير متاح الكريسماس ورأس السنة.', 'Half board (breakfast & dinner). Not available over Christmas & New Year.'),
                ...$this->prices(6600, 8400, [
                    ['2026-10-01', '2026-12-24', 6600, 8400],
                    ['2026-12-25', '2027-01-02', null, null, false],
                    ['2027-01-03', '2027-10-01', 7000, 8700],
                ]),
                'gallery' => $this->gallery('al-babenshal'),
            ],
            [
                'name' => ['ar' => 'بريزي آيلاند', 'en' => 'Breezy Island'],
                'description' => $hiace('الإقامة فطار وعشاء. رحلة الكريسماس (25 ديسمبر) بالهاي إس فقط - دبل فقط.', 'Half board (breakfast & dinner). Christmas trip (25 Dec) by Hi-Ace only — double rooms only.'),
                ...$this->prices(8500, 11500, [
                    ['2026-10-01', '2026-12-24', 8500, 11500],
                    ['2026-12-25', '2027-01-02', 13000, null],
                    ['2027-01-03', '2027-01-22', 8500, 11500],
                    ['2027-01-23', '2027-02-10', 9500, 12500],
                ]),
                'gallery' => $this->gallery('breezy-island'),
            ],
            [
                'name' => ['ar' => 'الواحة السعيدة', 'en' => 'Happy Oasis'],
                'description' => $hiace('الإقامة فطار وعشاء. غير متاح رأس السنة والكريسماس.', 'Half board (breakfast & dinner). Not available over Christmas & New Year.'),
                ...$this->prices(7500, 11500, [
                    ['2026-10-01', '2026-12-24', 7500, 11500],
                    ['2026-12-25', '2027-01-02', null, null, false],
                    ['2027-01-03', '2027-01-22', 7500, 11500],
                ]),
                'gallery' => [],
            ],
            [
                'name' => ['ar' => 'سيوة بالاس', 'en' => 'Siwa Palace'],
                'description' => $hiace(
                    "يقع في طريق فطناس.\nغرف فندقية راقية جدًا - كل الغرف على حمام السباحة ووسط مزارع النخيل.\nحمام سباحة - عين كبريتية - قعدات عربي - فطار متميز.\nالإقامة فطار وعشاء.",
                    "On the Fatnas road.\nVery elegant hotel rooms, all facing the pool among palm groves.\nSwimming pool, sulphur spring, Arabic-style seating and a great breakfast.\nHalf board (breakfast & dinner).",
                ),
                ...$this->prices(6500, 8300, [
                    ['2026-10-01', '2026-12-24', 6500, 8300],
                    ['2026-12-25', '2027-01-02', 7000, 9600],
                    ['2027-01-03', '2027-01-22', 6500, 8300],
                ]),
                'gallery' => $this->gallery('siwa-palace'),
            ],
            [
                'name' => ['ar' => 'قصر السلام (مودرن)', 'en' => 'Qasr El Salam (Modern)'],
                'description' => $hiace('الإقامة فطار وعشاء.', 'Half board (breakfast & dinner).'),
                ...$this->prices(6500, 8300, [
                    ['2026-10-01', '2026-12-24', 6500, 8300],
                    ['2027-01-03', '2027-01-22', 6500, 8300],
                ]),
                'gallery' => $this->gallery('qasr-el-salam'),
            ],
            [
                'name' => ['ar' => 'قصر السلام (إيكو)', 'en' => 'Qasr El Salam (Eco)'],
                'description' => $hiace('الإقامة فطار وعشاء.', 'Half board (breakfast & dinner).'),
                ...$this->prices(7200, 9000, [
                    ['2026-10-01', '2026-12-24', 7200, 9000],
                    ['2027-01-03', '2027-01-22', 7200, 9000],
                ]),
                'gallery' => $this->gallery('qasr-el-salam'),
            ],
            [
                'name' => ['ar' => 'سيوة شالي ريزورت', 'en' => 'Siwa Shali Resort'],
                'description' => $hiace(
                    "من أجمل الأماكن اللي ممكن تنزل فيها في سيوة.\nحمامات سباحة - عين مياه كبريتية - مساحات خضراء.\nغرف على الطراز البيئي السيوي.\nمطعم مميز وكافيه بأعدة سيوية.\nالإقامة فطار وعشاء.",
                    "One of the most beautiful places to stay in Siwa.\nSwimming pools, a sulphur spring and green gardens.\nRooms in traditional Siwan eco style.\nGreat restaurant and a café with Siwan seating.\nHalf board (breakfast & dinner).",
                ),
                ...$this->prices(5850, 7800, [
                    ['2026-10-01', '2026-12-24', 5850, 7800],
                    ['2026-12-25', '2027-01-02', 8000, 10100],
                    ['2027-01-03', '2027-01-22', 5850, 7800],
                ]),
                'gallery' => $this->gallery('siwa-shali-resort'),
            ],
            [
                'name' => ['ar' => 'نوارة سيوة', 'en' => 'Nawaret Siwa'],
                'description' => ['ar' => 'الإقامة فطار وعشاء.', 'en' => 'Half board (breakfast & dinner).'],
                ...$this->prices(4400, 5900, [
                    ['2026-12-01', '2026-12-24', 4400, 5900],
                    ['2026-12-25', '2027-01-02', 4700, 6200],
                    ['2027-01-03', '2027-01-18', 4400, 5900],
                    ['2027-01-19', '2027-02-08', 5300, 6500],
                ]),
                'gallery' => $this->gallery('nawaret-siwa'),
            ],
            [
                'name' => ['ar' => 'بيست وان', 'en' => 'Best One'],
                'description' => ['ar' => 'الإقامة فطار وعشاء.', 'en' => 'Half board (breakfast & dinner).'],
                ...$this->prices(5300, 6800, [
                    ['2026-12-01', '2026-12-24', 5300, 6800],
                    ['2026-12-25', '2027-01-02', 5500, 7000],
                    ['2027-01-03', '2027-01-18', 5300, 6800],
                    ['2027-01-19', '2027-02-08', 5500, 7000],
                ]),
                'gallery' => $this->gallery('best-one'),
            ],
            [
                'name' => ['ar' => 'أولى سيوة', 'en' => 'Ola Siwa'],
                'description' => $hiace('الإقامة فطار وعشاء.', 'Half board (breakfast & dinner).'),
                ...$this->prices(5500, 6800, [['2026-10-01', '2027-01-02', 5500, 6800]]),
                'gallery' => $this->gallery('ola-siwa'),
            ],
            [
                'name' => ['ar' => 'دهيبة', 'en' => 'Dehiba'],
                'description' => $hiace('الإقامة فطار وعشاء.', 'Half board (breakfast & dinner).'),
                ...$this->prices(6000, 7700, [
                    ['2026-10-01', '2026-12-24', 6000, 7700],
                    ['2026-12-30', '2027-01-02', 7000, 9000],
                    ['2027-01-03', '2027-01-22', 6000, 7700],
                    ['2027-01-23', '2027-02-07', 6500, 8000],
                ]),
                'gallery' => $this->gallery('dehiba'),
            ],
            [
                'name' => ['ar' => 'شمس سيوة', 'en' => 'Sun of Siwa'],
                'description' => ['ar' => 'الإقامة فطار وعشاء.', 'en' => 'Half board (breakfast & dinner).'],
                ...$this->prices(4700, 5900, [['2026-10-01', '2026-12-29', 4700, 5900]]),
                'gallery' => $this->gallery('sun-of-siwa'),
            ],
            [
                'name' => ['ar' => 'طغاغين - غرف روف توب', 'en' => 'Taghaghen - Rooftop Rooms'],
                'description' => $hiace(
                    "يقع في قلب بحيرة سيوة.\nكل الغرف مصممة على الطراز السيوي، والمبنى مصنوع من مواد طبيعية صديقة للبيئة.\nالإقامة فطار وعشاء.",
                    "Right in the heart of Siwa Lake.\nAll rooms in traditional Siwan style, built from natural eco-friendly materials.\nHalf board (breakfast & dinner).",
                ),
                ...$this->prices(7000, 8600, [['2026-10-01', '2026-12-29', 7000, 8600]]),
                'room_types' => [
                    ['name' => ['ar' => 'سويت', 'en' => 'Suite'], 'extra_price' => 1000, 'per_person' => true],
                ],
                'gallery' => $this->gallery('taghaghen'),
            ],
            [
                'name' => ['ar' => 'طغاغين - بانجلو', 'en' => 'Taghaghen - Bungalows'],
                'description' => $hiace(
                    "أكواخ (بانجلو) مطلة على بحيرة سيوة مباشرة.\nمبني من مواد طبيعية صديقة للبيئة على الطراز السيوي.\nالإقامة فطار وعشاء.",
                    "Bungalows directly overlooking Siwa Lake.\nBuilt from natural eco-friendly materials in Siwan style.\nHalf board (breakfast & dinner).",
                ),
                ...$this->prices(7900, 9700, [
                    ['2026-10-01', '2026-12-29', 7900, 9700],
                    ['2026-12-30', '2027-01-02', 8000, 12800],
                ]),
                'room_types' => [
                    ['name' => ['ar' => 'بانجلو صف أول على البحيرة', 'en' => 'Front-row Lake Bungalow'], 'extra_price' => 300, 'per_person' => true],
                ],
                'gallery' => $this->gallery('taghaghen'),
            ],
            [
                'name' => ['ar' => 'أدرار تازيري', 'en' => 'Adrar Taziry'],
                'description' => $hiace('الإقامة فطار وعشاء.', 'Half board (breakfast & dinner).'),
                ...$this->prices(5600, 7000, [['2026-10-01', '2026-12-29', 5600, 7000]]),
                'room_types' => [
                    // Sheet: "8000 للفرد في الغرفة البرايفت" vs 5600 standard → +2400 / 3 nights.
                    ['name' => ['ar' => 'غرفة برايفت', 'en' => 'Private Room'], 'extra_price' => 800, 'per_person' => true],
                ],
                'gallery' => $this->gallery('adrar-taziry'),
            ],
            [
                'name' => ['ar' => 'كينج سيوة', 'en' => 'King Siwa'],
                'description' => $hiace('الإقامة فطار وعشاء.', 'Half board (breakfast & dinner).'),
                ...$this->prices(5000, 6500, [['2026-10-01', '2026-12-29', 5000, 6500]]),
                'gallery' => $this->gallery('king-siwa'),
            ],
            [
                'name' => ['ar' => 'كامب علي خالد', 'en' => 'Ali Khaled Camp'],
                'description' => ['ar' => 'الإقامة فطار وعشاء.', 'en' => 'Half board (breakfast & dinner).'],
                ...$this->prices(5500, 7000, [
                    ['2026-10-01', '2026-12-24', 5500, 7000],
                    ['2026-12-30', '2027-01-02', 5900, 7500],
                    ['2027-01-03', '2027-02-07', 5900, 7500],
                ]),
                'gallery' => [],
            ],
            [
                'name' => ['ar' => 'ميدور', 'en' => 'Medur'],
                'stars' => 5,
                'description' => $hiace(
                    "فندق 5 نجوم - حمام سباحة خارجي - عين ساخنة.\nالإقامة فطار وعشاء.\nغير متاح رأس السنة ولا آخر 2 ويك إند في ديسمبر.",
                    "5-star hotel with an outdoor pool and a hot spring.\nHalf board (breakfast & dinner).\nNot available over New Year or the last two weekends of December.",
                ),
                ...$this->prices(7500, 11500, [
                    ['2026-10-01', '2026-12-16', 7500, 11500],
                    ['2026-12-17', '2027-01-02', null, null, false],
                    ['2027-01-03', '2027-01-21', 7500, 11500],
                    ['2027-01-22', '2027-02-07', 7700, 11600],
                ]),
                'gallery' => $this->gallery('medur'),
            ],
            [
                'name' => ['ar' => 'كامب الدكرور', 'en' => 'Dakrour Camp'],
                'description' => ['ar' => 'الإقامة فطار وعشاء.', 'en' => 'Half board (breakfast & dinner).'],
                ...$this->prices(4200, 5000, [['2026-10-01', '2026-12-29', 4200, 5000]]),
                'gallery' => $this->gallery('dakrour-camp'),
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function extras(): array
    {
        return [
            [
                'title' => ['ar' => 'السفر بالهاي إس بدل الأتوبيس', 'en' => 'Travel by Hi-Ace instead of the bus'],
                'description' => ['ar' => 'انتقالات بميكروباص هاي إس من وإلى القاهرة.', 'en' => 'Hi-Ace minibus transfers from and to Cairo.'],
                'price' => 1000,
                'charge_type' => PackageExtra::CHARGE_PER_PERSON,
            ],
            [
                'title' => ['ar' => 'سفاري بحر الرمال وساند بوردنج', 'en' => 'Great Sand Sea Safari & Sandboarding'],
                'description' => ['ar' => 'للأجانب بزيادة 900 جنيه للفرد شامل التصاريح.', 'en' => 'Foreign nationals: +900 EGP per person including permits.'],
                'price' => 1350,
                'charge_type' => PackageExtra::CHARGE_PER_PERSON,
                'image' => 'packages/siwa-dunes.jpg',
            ],
            [
                'title' => ['ar' => 'تخييم في الصحراء بعد السفاري', 'en' => 'Desert Camping after the Safari'],
                'description' => null,
                'price' => 900,
                'charge_type' => PackageExtra::CHARGE_PER_PERSON,
            ],
            [
                'title' => ['ar' => 'كهف الملح', 'en' => 'Salt Cave'],
                'description' => null,
                'price' => 300,
                'charge_type' => PackageExtra::CHARGE_PER_PERSON,
            ],
            [
                'title' => ['ar' => 'فطار يوم الوصول', 'en' => 'Breakfast on Arrival Day'],
                'description' => null,
                'price' => 200,
                'charge_type' => PackageExtra::CHARGE_PER_PERSON,
            ],
        ];
    }

    /**
     * Base price/single_price plus seasons built from [from, to, price, single, available?] rows.
     */
    private function prices(float $price, ?float $single, array $seasons): array
    {
        return [
            'price' => $price,
            'single_price' => $single,
            'seasons' => array_map(fn (array $row) => [
                'from' => $row[0],
                'to' => $row[1],
                'price' => $row[2],
                'single_price' => $row[3],
                'available' => $row[4] ?? true,
            ], $seasons),
        ];
    }

    /**
     * The hotel's downloaded photos on the public disk (hotels/siwa/<slug>-<n>.jpg).
     */
    private function gallery(string $slug): array
    {
        return collect(Storage::disk('public')->files(self::IMAGES_DIR))
            ->filter(fn ($path) => preg_match('#/'.preg_quote($slug, '#').'-\d+\.jpg$#', $path))
            ->sortBy(fn ($path) => (int) preg_replace('/\D/', '', basename($path)))
            ->values()
            ->all();
    }

    /**
     * Update the related row whose Arabic $field matches, or create it. Returns its id.
     */
    private function upsertByArabic($relation, string $field, array $attributes): int
    {
        $existing = $relation->get()->first(fn ($model) => ($model->{$field}['ar'] ?? null) === $attributes[$field]['ar']);

        $attributes += ['room_types' => null, 'stars' => null, 'image' => null];
        $attributes = array_intersect_key($attributes, array_flip($relation->getRelated()->getFillable()));

        if ($existing) {
            $existing->update($attributes);

            return $existing->id;
        }

        return $relation->create($attributes)->id;
    }
}
