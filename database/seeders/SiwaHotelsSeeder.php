<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\PackageExtra;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

/**
 * Live Siwa trips — one trip (package) per hotel, e.g. "رحلة سيوة - فندق ميدور" —
 * from the "All Hotels" price sheet (Siwa tab). Each trip gets the shared
 * programme/description from PackageSeeder, its single hotel (seasonal
 * double/triple + single prices per person for the 4 days / 3 nights trip,
 * photos, room upgrades), the optional extras, and two departures a week —
 * Thursday and Sunday — until LAST_DEPARTURE, only on the dates the hotel is available.
 *
 * Re-running it updates trips in place (matched by slug siwa-<hotel>); the
 * trip's hotel/extras are matched by Arabic name, and missing dates are added.
 */
class SiwaHotelsSeeder extends Seeder
{
    private const IMAGES_DIR = 'hotels/siwa';

    /** Trips leave every Thursday and Sunday, the last one on 4 Feb 2027. */
    private const DEPARTURE_DAYS = [CarbonInterface::THURSDAY, CarbonInterface::SUNDAY];

    private const LAST_DEPARTURE = '2027-02-04';

    private const NOTE_HIACE = 'الهاي إس بزيادة 1000 جنيه للفرد.';

    private const NOTE_HIACE_EN = 'Hi-Ace transport: +1,000 EGP per person.';

    /**
     * Main trip photos: Siwa itself, the salt lakes and the safari (hotel photos
     * stay in the hotel section). Salt lakes/safari/desert lake are public-domain
     * Wikimedia Commons photos.
     */
    public const SCENIC_GALLERY = [
        'packages/siwa-salt-lake-1.jpg',
        'packages/siwa-safari-1.jpg',
        'packages/siwa-dakrour.jpg',
        'packages/siwa-salt-lake-2.jpg',
        'packages/siwa-dunes.jpg',
        'packages/siwa-safari-2.jpg',
        'packages/siwa-salt-lake-3.jpg',
        'packages/siwa-desert-lake.jpg',
        'packages/siwa-2.jpg',
        'packages/siwa-1.jpg',
    ];

    /**
     * @param  array<string, mixed>  $shared  Package attributes common to every trip (from PackageSeeder).
     */
    public function run(array $shared = []): void
    {
        if ($shared === []) {
            $this->call(PackageSeeder::class);

            return;
        }

        foreach ($this->hotels() as $index => $hotel) {
            $this->syncTrip($shared, $hotel, $index);
        }
    }

    /**
     * Slugs of every Siwa trip this seeder creates.
     *
     * @return array<int, string>
     */
    public static function tripSlugs(): array
    {
        return array_map(fn (array $hotel) => self::tripSlug($hotel['slug']), (new self)->hotels());
    }

    private static function tripSlug(string $hotelSlug): string
    {
        return 'siwa-'.$hotelSlug;
    }

    private function syncTrip(array $shared, array $hotel, int $index): void
    {
        // Same Siwa photos for every trip, rotated so each card on the homepage gets a different cover.
        $offset = $index % 6;
        $gallery = array_merge(array_slice(self::SCENIC_GALLERY, $offset), array_slice(self::SCENIC_GALLERY, 0, $offset));
        $isCamp = str_starts_with($hotel['name']['ar'], 'كامب');

        $package = Package::updateOrCreate(['slug' => self::tripSlug($hotel['slug'])], $shared + [
            'title' => [
                'ar' => 'رحلة سيوة - '.($isCamp ? '' : 'فندق ').$hotel['name']['ar'],
                'en' => 'Siwa Trip – '.$hotel['name']['en'],
            ],
            // Homepage card shows the hotel; the trip page then adds the Siwa scenery.
            'image_path' => $hotel['gallery'][0] ?? $gallery[0],
            'gallery' => $gallery,
            'stars' => $hotel['stars'] ?? null,
            'price' => $hotel['price'],
            'room_types' => null,
        ]);

        $hotelId = $this->upsertByArabic($package->hotels(), 'name', $hotel + ['sort_order' => 0]);
        $package->hotels()->whereKeyNot($hotelId)->get()->each->delete();

        $keptExtraIds = [];
        foreach ($this->extras() as $sortOrder => $extra) {
            $keptExtraIds[] = $this->upsertByArabic($package->extras(), 'title', $extra + ['sort_order' => $sortOrder]);
        }
        $package->extras()->whereNotIn('id', $keptExtraIds)->get()->each->delete();

        // Bus every Thursday and Sunday at 10 PM from Abdel Moneim Riad, back 3 days later
        // (4 days / 3 nights) — only the dates this hotel can be booked for. Starts tomorrow.
        $hotelModel = $package->hotels()->findOrFail($hotelId);

        for ($departure = today()->addDay(); $departure->lte(self::LAST_DEPARTURE); $departure = $departure->copy()->addDay()) {
            if (in_array($departure->dayOfWeek, self::DEPARTURE_DAYS, true)
                && $hotelModel->isAvailableOn($departure)
                && $package->departures()->whereDate('departure_date', $departure)->doesntExist()) {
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
                'slug' => 'nour-el-waha',
                'stars' => 5,
                'description' => $hiace($luxuryAr."\nمتاح رأس السنة.", $luxuryEn."\nAvailable over New Year."),
                ...$this->prices(6000, 7600, [['2026-10-01', '2027-02-20', 6000, 7600]]),
                'gallery' => $this->gallery('nour-el-waha'),
            ],
            [
                'name' => ['ar' => 'دريم لودج', 'en' => 'Dream Lodge'],
                'slug' => 'dream-lodge',
                'description' => $hiace(
                    "موقع استراتيجي قريب من وسط البلد ومن جبل الموتى - أحد أهم المزارات السياحية في سيوة.\nحديقة مليئة بالورد والألوان والرسومات.\nحمام سباحة - مطعم - أنشطة ترفيهية مسائية.\nواي فاي طوال الوقت - غرف مكيفة بحمام داخلي.\nالإقامة فطار وعشاء.",
                    "Great location close to the town centre and the Mountain of the Dead, one of Siwa's top sights.\nA garden full of flowers, colours and murals.\nSwimming pool, restaurant and evening entertainment.\nWi-Fi throughout, air-conditioned rooms with en-suite bathrooms.\nHalf board (breakfast & dinner).",
                ),
                ...$this->prices(6000, 7600, [
                    ['2026-10-01', '2026-12-24', 6000, 7600],
                    ['2026-12-25', '2027-01-02', 6000, 7600],
                ]),
                'gallery' => $this->gallery('dream-lodge'),
            ],
            [
                'name' => ['ar' => 'أغبنشال', 'en' => 'Agbenshal'],
                'slug' => 'agbenshal',
                'description' => $hiace('الإقامة فطار وعشاء. متاح الكريسماس ورأس السنة.', 'Half board (breakfast & dinner). Available over Christmas & New Year.'),
                ...$this->prices(4900, 6500, [
                    ['2026-10-01', '2026-12-24', 4900, 6500],
                    ['2026-12-25', '2027-01-02', 5500, 6800],
                    ['2027-01-03', '2027-01-22', 4900, 6500],
                    ['2027-01-23', '2027-02-07', 5500, 7000],
                ]),
                'gallery' => $this->gallery('agbenshal'),
            ],
            [
                'name' => ['ar' => 'وزيدي ريزورت', 'en' => 'Wazidi Resort'],
                'slug' => 'wazidi-resort',
                'stars' => 5,
                'description' => $hiace($luxuryAr."\nغير متاح رأس السنة.", $luxuryEn."\nNot available over New Year."),
                ...$this->prices(7700, 9700, [['2026-10-01', '2026-12-29', 7700, 9700]]),
                'gallery' => $this->gallery('wazidi-resort'),
            ],
            [
                'name' => ['ar' => 'كنوز شالي إيكولودج', 'en' => 'Kenoz Shali Ecolodge'],
                'slug' => 'kenoz-shali',
                'description' => $hiace('الإقامة فطار وعشاء. متاح الكريسماس ورأس السنة.', 'Half board (breakfast & dinner). Available over Christmas & New Year.'),
                ...$this->prices(6600, 8400, [
                    ['2026-10-01', '2026-12-24', 6600, 8400],
                    ['2026-12-25', '2027-10-01', 7000, 8700],
                ]),
                'gallery' => $this->gallery('kenoz-shali'),
            ],
            [
                'name' => ['ar' => 'البابنشال إيكولودج', 'en' => 'Al Babenshal Eco Lodge'],
                'slug' => 'al-babenshal',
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
                'slug' => 'breezy-island',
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
                'slug' => 'happy-oasis',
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
                'slug' => 'siwa-palace',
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
                'image' => 'packages/siwa-safari-2.jpg',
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
     * The hotel's photos as public-disk paths (hotels/siwa/<slug>-<n>.jpg), listed from
     * database/seeders/images — LaunchSiwaSeeder copies that folder onto the public disk.
     */
    private function gallery(string $slug): array
    {
        return collect(File::files(database_path('seeders/images/'.self::IMAGES_DIR)))
            ->map(fn ($file) => $file->getFilename())
            ->filter(fn ($name) => preg_match('#^'.preg_quote($slug, '#').'-\d+\.jpg$#', $name))
            ->sortBy(fn ($name) => (int) preg_replace('/\D/', '', $name))
            ->map(fn ($name) => self::IMAGES_DIR.'/'.$name)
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
