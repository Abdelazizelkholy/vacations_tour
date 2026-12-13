<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Package;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::where('slug', 'siwa')->first();

        $package = Package::updateOrCreate(
            ['slug' => 'siwa-oasis-trip-4-days'],
            [
                'category_id' => $category->id,
                'title' => ['ar' => 'رحلة سيوة 4 أيام / 3 ليالي', 'en' => 'Siwa Trip – 4 Days / 3 Nights'],
                'destination' => ['ar' => 'واحة سيوة، مطروح', 'en' => 'Siwa Oasis, Matrouh'],
                'image_path' => 'packages/siwa-1.jpg',
                'gallery' => ['packages/siwa-1.jpg', 'packages/siwa-2.jpg'],
                // Fallback only — SiwaHotelsSeeder resets it to the cheapest hotel.
                'price' => 4200,
                'price_type' => 'per_person',
                'nights' => 3,
                'duration_text' => ['ar' => '4 أيام / 3 ليالي', 'en' => '4 Days / 3 Nights'],
                // Room upgrades are set per hotel (see $hotels below).
                'room_types' => null,
                'description' => [
                    'ar' => "رحلة 4 أيام / 3 ليالي إلى واحة سيوة الساحرة، تجمع بين استكشاف المعالم التاريخية والاستمتاع بالطبيعة الصحراوية والعيون الطبيعية الساخنة.\n\n"
                        ."الرحلة تشمل:\n"
                        ."• الانتقالات من وإلى القاهرة بالأتوبيس (كل خميس الساعة 10 مساءً من عبد المنعم رياض)\n"
                        ."• الإقامة 3 ليالي بالفندق اللي تختاره\n"
                        ."• 3 وجبات إفطار و3 وجبات عشاء\n"
                        ."• جميع المزارات والرحلات الداخلية المذكورة بالبرنامج\n\n"
                        ."الأسعار للفرد الواحد وبتختلف حسب الفندق وموعد الرحلة. السفر بالهاي إس متاح بزيادة 1000 جنيه للفرد.",
                    'en' => "A 4-day / 3-night trip to the enchanting Siwa Oasis, combining historical exploration with the desert scenery and natural hot springs.\n\n"
                        ."The trip includes:\n"
                        ."• Bus transfers from and to Cairo (every Thursday at 10 PM from Abdel Moneim Riad)\n"
                        ."• 3 nights at the hotel of your choice\n"
                        ."• 3 breakfasts and 3 dinners\n"
                        ."• All sightseeing and internal tours listed in the programme\n\n"
                        ."Prices are per person and depend on the hotel and trip date. Hi-Ace transport is available for +1,000 EGP per person.",
                ],
                'itinerary' => [
                    [
                        'day_label' => ['ar' => 'اليوم الأول', 'en' => 'Day 1'],
                        'day_title' => ['ar' => 'الوصول والترحيب السيوي', 'en' => 'Arrival & Siwan Welcome'],
                        'image' => 'packages/siwa-1.jpg',
                        'details' => [
                            'ar' => "الوصول لسيوة\nالتحرك للفندق واستلام الغرف\nزيارة قلعة شالي\nالتوجه لجزيرة فطناس لمشاهدة أروع منظر للغروب\nتناول العشاء من أشهر المأكولات السيوية\nالاستمتاع بنبع العيون الطبيعية الساخنة وسهرة سيوية",
                            'en' => "Arrival in Siwa\nTransfer to the hotel and check-in\nVisit Shali Fortress\nHead to Fatnas Island for a stunning sunset view\nDinner featuring famous Siwan cuisine\nEnjoy the natural hot springs and a Siwan evening",
                        ],
                    ],
                    [
                        'day_label' => ['ar' => 'اليوم الثاني', 'en' => 'Day 2'],
                        'day_title' => ['ar' => 'البحيرات المالحة وجزر سيوة', 'en' => 'Salt Lakes & Siwan Islands'],
                        'image' => 'packages/siwa-2.jpg',
                        'details' => [
                            'ar' => "الإفطار صباحًا بالفندق\nزيارة كهف الملح (اختياري)\nزيارة البحيرات المالحة والاستمتاع بالطفو على الماء في البحر الميت المصري\nالتحرك لمشاهدة الغروب من إحدى أجمل جزر سيوة\nالذهاب للسوق لشراء الهدايا التذكارية مثل التمر والزيتون والعسل",
                            'en' => "Breakfast at the hotel\nVisit the Salt Cave (optional)\nVisit the salt lakes and float in Egypt's Dead Sea\nWatch the sunset from one of Siwa's most beautiful islands\nShop for souvenirs like dates, olives, and honey",
                        ],
                    ],
                    [
                        'day_label' => ['ar' => 'اليوم الثالث', 'en' => 'Day 3'],
                        'day_title' => ['ar' => 'المعابد الأثرية وسفاري الصحراء', 'en' => 'Ancient Temples & Desert Safari'],
                        'image' => 'packages/siwa-dakrour.jpg',
                        'details' => [
                            'ar' => "الإفطار بالفندق\nزيارة معبد أوراكل القديم في آمون\nزيارة قاعة تتويج الإسكندر ومقبرة جبل الموتى\nسفاري بحر الرمال بعربيات 4×4 (اختياري)\nالتزحلق على الرمال ومشاهدة الغروب من أعلى نقطة بالصحراء (ضمن السفاري الاختياري)\nتخييم في الصحراء بعد السفاري (اختياري)",
                            'en' => "Breakfast at the hotel\nVisit the ancient Oracle Temple of Amun\nVisit Alexander's coronation hall and the Mountain of the Dead\nGreat Sand Sea 4x4 safari (optional)\nSandboarding and sunset from the highest dune (part of the optional safari)\nDesert camping after the safari (optional)",
                        ],
                    ],
                    [
                        'day_label' => ['ar' => 'اليوم الرابع', 'en' => 'Day 4'],
                        'day_title' => ['ar' => 'وداعًا للواحة', 'en' => 'Farewell to the Oasis'],
                        'image' => 'packages/siwa-dunes.jpg',
                        'details' => [
                            'ar' => "الإفطار صباحًا\nالعودة للمدينة وجولة حرة بالسوق\nالتحرك للقاهرة ظهرًا",
                            'en' => "Breakfast\nReturn to town for free time at the market\nDepart for Cairo at noon",
                        ],
                    ],
                ],
                // Real hotels (with prices & photos) replace the old generic accommodation tabs.
                'accommodations' => [],
                'is_featured' => true,
                // Hotels range from camps to 5-star, so no single star rating; no real reviews yet.
                'stars' => null,
                'rating' => null,
                'review_count' => null,
                'has_aqua_park' => false,
                // Half board (breakfast & dinner), not all-inclusive.
                'is_all_inclusive' => false,
                'is_beachfront' => false,
                'is_kids_friendly' => true,
                'is_day_use' => false,
            ]
        );

        $this->call(SiwaHotelsSeeder::class);
    }
}
