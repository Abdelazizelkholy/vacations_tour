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

        $halfBoardAr = 'الإقامة فطار وعشاء.';
        $halfBoardEn = 'Half board (breakfast & dinner).';
        $ecoAr = 'إيكولودج مبني بالطريقة السيوية التقليدية (الكرشيف) وسط النخيل.';
        $ecoEn = 'An eco-lodge built the traditional Siwan way (kershef) among the palm groves.';
        $springAr = 'فندق بعين مياه ساخنة طبيعية.';
        $springEn = 'A hotel with a natural hot spring.';
        $lakeAr = 'على بحيرة سيوة مباشرة.';
        $lakeEn = 'Right on Siwa Lake.';

        return [
            [
                'name' => ['ar' => 'دريم لودج', 'en' => 'Dream Lodge'],
                'slug' => 'dream-lodge',
                'description' => $hiace(
                    "موقع استراتيجي قريب من وسط البلد ومن جبل الموتى - أحد أهم المزارات السياحية في سيوة.\nحديقة مليئة بالورد والألوان والرسومات.\nحمام سباحة - مطعم - أنشطة ترفيهية مسائية.\nواي فاي طوال الوقت - غرف مكيفة بحمام داخلي.\n".$halfBoardAr,
                    "Great location close to the town centre and the Mountain of the Dead, one of Siwa's top sights.\nA garden full of flowers, colours and murals.\nSwimming pool, restaurant and evening entertainment.\nWi-Fi throughout, air-conditioned rooms with en-suite bathrooms.\n".$halfBoardEn,
                ),
                ...$this->prices(6000, 7600),
                'gallery' => $this->gallery('dream-lodge'),
            ],
            [
                'name' => ['ar' => 'نور الواحة', 'en' => 'Nour El Waha'],
                'slug' => 'nour-el-waha',
                'stars' => 5,
                'description' => $hiace($luxuryAr, $luxuryEn),
                ...$this->prices(6000, 7600),
                'gallery' => $this->gallery('nour-el-waha'),
            ],
            [
                'name' => ['ar' => 'أولى سيوة', 'en' => 'Ola Siwa'],
                'slug' => 'ola-siwa',
                'description' => $hiace($halfBoardAr, $halfBoardEn),
                ...$this->prices(5500, 6800),
                'gallery' => $this->gallery('ola-siwa'),
            ],
            [
                'name' => ['ar' => 'أغبنشال', 'en' => 'Agbenshal'],
                'slug' => 'agbenshal',
                'description' => $hiace($ecoAr."\n".$halfBoardAr, $ecoEn."\n".$halfBoardEn),
                ...$this->prices(5000, 6700, christmas: [5500, 6800]),
                'gallery' => $this->gallery('agbenshal'),
            ],
            [
                'name' => ['ar' => 'البابنشال إيكولودج', 'en' => 'Al Babenshal Eco Lodge'],
                'slug' => 'al-babenshal',
                'description' => $hiace($ecoAr."\n".$halfBoardAr, $ecoEn."\n".$halfBoardEn),
                ...$this->prices(7000, 8700),
                'gallery' => $this->gallery('al-babenshal'),
            ],
            [
                'name' => ['ar' => 'كنوز شالي إيكولودج', 'en' => 'Kenoz Shali Ecolodge'],
                'slug' => 'kenoz-shali',
                'description' => $hiace($ecoAr."\n".$halfBoardAr, $ecoEn."\n".$halfBoardEn),
                ...$this->prices(7000, 8700),
                'gallery' => $this->gallery('kenoz-shali'),
            ],
            [
                'name' => ['ar' => 'غاليت إيكولودج', 'en' => 'Ghaliet Ecolodge'],
                'slug' => 'ghaliet-ecolodge',
                'description' => $hiace($ecoAr."\n".$halfBoardAr, $ecoEn."\n".$halfBoardEn),
                ...$this->prices(8000, 9800),
                'gallery' => $this->gallery('ghaliet-ecolodge'),
            ],
            [
                'name' => ['ar' => 'ميدور', 'en' => 'Medur'],
                'slug' => 'medur',
                'stars' => 5,
                'description' => $hiace(
                    "فندق 5 نجوم - حمام سباحة خارجي - عين مياه ساخنة.\n".$halfBoardAr,
                    "5-star hotel with an outdoor pool and a hot spring.\n".$halfBoardEn,
                ),
                ...$this->prices(7500, 11200),
                'gallery' => $this->gallery('medur'),
            ],
            [
                'name' => ['ar' => 'أدرار تازيري', 'en' => 'Adrar Taziry'],
                'slug' => 'adrar-taziry',
                'description' => $hiace($springAr."\n".$halfBoardAr, $springEn."\n".$halfBoardEn),
                ...$this->prices(5600, 7000, christmas: [6500, 8000]),
                'gallery' => $this->gallery('adrar-taziry'),
            ],
            [
                'name' => ['ar' => 'وزيدي ريزورت', 'en' => 'Wazidi Resort'],
                'slug' => 'wazidi-resort',
                'stars' => 5,
                'description' => $hiace($lakeAr."\n".$luxuryAr, $lakeEn."\n".$luxuryEn),
                ...$this->prices(8500, 11500),
                'gallery' => $this->gallery('wazidi-resort'),
            ],
            [
                'name' => ['ar' => 'بريزي آيلاند', 'en' => 'Breezy Island'],
                'slug' => 'breezy-island',
                'description' => $hiace($lakeAr."\n".$halfBoardAr, $lakeEn."\n".$halfBoardEn),
                ...$this->prices(9500, 12500),
                'gallery' => $this->gallery('breezy-island'),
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
     * A hotel's regular double/triple + single price (valid all season). A hotel with a
     * different Christmas & New Year price gets seasons instead: regular before and after,
     * [christmas double, christmas single] in between. Seasons must cover every trip date —
     * once a hotel has seasons, a date outside all of them makes it unbookable.
     */
    private function prices(float $price, float $single, ?array $christmas = null): array
    {
        $season = fn (string $from, string $to, float $p, float $s) => [
            'from' => $from, 'to' => $to, 'price' => $p, 'single_price' => $s, 'available' => true,
        ];

        return [
            'price' => $price,
            'single_price' => $single,
            'seasons' => $christmas === null ? null : [
                $season('2026-10-01', '2026-12-24', $price, $single),
                $season('2026-12-25', '2027-01-02', $christmas[0], $christmas[1]),
                $season('2027-01-03', '2027-12-31', $price, $single),
            ],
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
