<?php

namespace Database\Seeders;

use App\Models\Package;
use App\Models\PackageExtra;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Seeder;

/**
 * Hotels (with per-hotel room upgrades and photos), extras and trip dates for
 * the demo Siwa package. Safe to re-run: hotels/extras are matched by their
 * Arabic name and updated in place (other hotels/extras added via the admin
 * are left alone), and dates are only added when no upcoming date exists.
 */
class SiwaHotelsSeeder extends Seeder
{
    public function run(): void
    {
        $package = Package::where('slug', 'siwa-oasis-trip-4-days')->first();

        if (! $package) {
            $this->command?->warn('Siwa package not found — run PackageSeeder first.');

            return;
        }

        $hotels = [
            [
                'name' => ['ar' => 'نزل سيوة البيئي', 'en' => 'Siwa Eco-Lodge'],
                'description' => [
                    'ar' => "نزل بسيط بطراز سيوي تقليدي في قلب الواحة.\nتكييف هواء، إفطار يومي، وقريب من السوق وقلعة شالي.",
                    'en' => "Simple traditional Siwan-style lodge in the heart of the oasis.\nAir conditioning, daily breakfast, walking distance to the market and Shali Fortress.",
                ],
                'stars' => 3,
                'price' => 4200,
                'room_types' => [
                    ['name' => ['ar' => 'غرفة ستاندرد', 'en' => 'Standard Room'], 'extra_price' => 0],
                    ['name' => ['ar' => 'غرفة مطلة على الحديقة', 'en' => 'Garden View Room'], 'extra_price' => 150],
                ],
                'gallery' => ['packages/siwa-1.jpg', 'packages/siwa-dakrour.jpg'],
            ],
            [
                'name' => ['ar' => 'منتجع الواحة', 'en' => 'Oasis Resort'],
                'description' => [
                    'ar' => "منتجع مطل على الواحة مع حمام سباحة طبيعي.\nإفطار وعشاء يوميًا، وجلسات سهر سيوية.",
                    'en' => "Resort overlooking the oasis with a natural spring pool.\nDaily breakfast and dinner, and Siwan evening gatherings.",
                ],
                'stars' => 4,
                'price' => 5200,
                'room_types' => [
                    ['name' => ['ar' => 'غرفة ستاندرد مطلة على الحديقة', 'en' => 'Standard Room - Garden View'], 'extra_price' => 0],
                    ['name' => ['ar' => 'غرفة سوبريور مطلة على حمام السباحة', 'en' => 'Superior Room - Pool View'], 'extra_price' => 250],
                    ['name' => ['ar' => 'غرفة سوبريور مطلة على الواحة', 'en' => 'Superior Room - Oasis View'], 'extra_price' => 350],
                ],
                'gallery' => ['packages/siwa-2.jpg', 'packages/siwa-1.jpg'],
            ],
            [
                'name' => ['ar' => 'منتجع الكثبان الفاخر', 'en' => 'Dunes Luxury Resort'],
                'description' => [
                    'ar' => "منتجع فاخر على أطراف بحر الرمال الأعظم.\nإقامة شاملة الإفطار والعشاء، حمام سباحة، وإطلالة مباشرة على الكثبان والغروب.",
                    'en' => "Luxury resort on the edge of the Great Sand Sea.\nHalf board, swimming pool, and direct views of the dunes and sunset.",
                ],
                'stars' => 5,
                'price' => 7800,
                'room_types' => [
                    ['name' => ['ar' => 'غرفة ديلوكس', 'en' => 'Deluxe Room'], 'extra_price' => 0],
                    ['name' => ['ar' => 'غرفة مطلة على الكثبان', 'en' => 'Dunes View Room'], 'extra_price' => 400],
                    ['name' => ['ar' => 'جناح بحمام سباحة خاص', 'en' => 'Suite with Private Pool'], 'extra_price' => 1200],
                ],
                'gallery' => ['packages/siwa-dunes.jpg', 'packages/siwa-2.jpg'],
            ],
        ];

        $extras = [
            [
                'title' => ['ar' => 'سفاري 4×4 خاصة', 'en' => 'Private 4x4 Safari'],
                'description' => [
                    'ar' => 'عربية خاصة ليك ولمجموعتك في بحر الرمال، مع التزحلق على الرمال ومشاهدة الغروب.',
                    'en' => 'A private 4x4 for your group into the Great Sand Sea, with sandboarding and sunset.',
                ],
                'price' => 600,
                'charge_type' => PackageExtra::CHARGE_PER_PERSON,
                'image' => 'packages/siwa-dunes.jpg',
            ],
            [
                'title' => ['ar' => 'جلسة الدفن في الرمال', 'en' => 'Hot Sand Therapy Session'],
                'description' => [
                    'ar' => 'جلسة علاجية تقليدية في رمال جبل الدكرور الساخنة.',
                    'en' => 'Traditional therapy session in the hot sands of Mount Dakrour.',
                ],
                'price' => 400,
                'charge_type' => PackageExtra::CHARGE_PER_PERSON,
                'image' => 'packages/siwa-dakrour.jpg',
            ],
            [
                'title' => ['ar' => 'عشاء بدوي خاص', 'en' => 'Private Bedouin Dinner'],
                'description' => [
                    'ar' => 'عشاء خاص في الصحراء تحت النجوم مع شاي بدوي ونار.',
                    'en' => 'A private dinner in the desert under the stars, with Bedouin tea and a campfire.',
                ],
                'price' => 1500,
                'charge_type' => PackageExtra::CHARGE_PER_BOOKING,
                'image' => 'packages/siwa-1.jpg',
            ],
        ];

        foreach ($hotels as $sortOrder => $hotel) {
            $this->upsertByArabic($package->hotels(), 'name', $hotel + ['sort_order' => $sortOrder]);
        }

        foreach ($extras as $sortOrder => $extra) {
            $this->upsertByArabic($package->extras(), 'title', $extra + ['sort_order' => $sortOrder]);
        }

        // Room upgrades now live on the hotels; the package price is only a fallback, kept at the cheapest hotel.
        $package->update(['room_types' => null, 'price' => min(array_column($hotels, 'price'))]);

        if ($package->departures()->upcoming()->doesntExist()) {
            $firstThursday = today()->next('thursday');

            foreach (range(0, 5) as $week) {
                $departure = $firstThursday->copy()->addWeeks($week);

                $package->departures()->create([
                    'departure_date' => $departure,
                    'return_date' => $departure->copy()->addDays(3),
                    'seats' => 30,
                ]);
            }
        }
    }

    /**
     * Update the related row whose Arabic $field matches, or create it.
     */
    private function upsertByArabic(HasMany $relation, string $field, array $attributes): void
    {
        $existing = $relation->get()->first(fn ($model) => ($model->{$field}['ar'] ?? null) === $attributes[$field]['ar']);

        $existing ? $existing->update($attributes) : $relation->create($attributes);
    }
}
