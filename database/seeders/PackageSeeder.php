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

        Package::updateOrCreate(
            ['slug' => 'siwa-oasis-trip-4-days'],
            [
                'category_id' => $category->id,
                'title' => ['ar' => 'رحلة سيوة', 'en' => 'Siwa Trip'],
                'destination' => ['ar' => 'واحة سيوة، مطروح', 'en' => 'Siwa Oasis, Matrouh'],
                'image_path' => 'packages/siwa-1.jpg',
                'gallery' => ['packages/siwa-1.jpg', 'packages/siwa-2.jpg'],
                'price' => 5200,
                'price_type' => 'per_person',
                'nights' => 3,
                'duration_text' => ['ar' => '4 أيام / 3 ليالي', 'en' => '4 Days / 3 Nights'],
                'schedules' => [
                    ['day' => 'thursday', 'duration_text' => ['ar' => '4 أيام / 3 ليالي', 'en' => '4 Days / 3 Nights']],
                    ['day' => 'sunday', 'duration_text' => ['ar' => '4 أيام / 3 ليالي', 'en' => '4 Days / 3 Nights']],
                ],
                'room_types' => [
                    ['name' => ['ar' => 'غرفة ستاندرد مطلة على الحديقة', 'en' => 'Standard Room - Garden View'], 'extra_price' => 0],
                    ['name' => ['ar' => 'غرفة سوبريور مطلة على حمام السباحة', 'en' => 'Superior Room - Pool View'], 'extra_price' => 250],
                    ['name' => ['ar' => 'غرفة سوبريور مطلة على الواحة', 'en' => 'Superior Room - Oasis View'], 'extra_price' => 350],
                ],
                'description' => [
                    'ar' => 'رحلة 4 أيام / 3 ليالي إلى واحة سيوة الساحرة، تجمع بين استكشاف المعالم التاريخية والاستمتاع بالطبيعة الصحراوية والعيون الطبيعية الساخنة.',
                    'en' => 'A 4-day / 3-night trip to the enchanting Siwa Oasis, combining historical exploration with the desert scenery and natural hot springs.',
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
                            'ar' => "الإفطار بالفندق\nزيارة معبد أوراكل القديم في آمون\nزيارة قاعة تتويج الإسكندر ومقبرة جبل الموتى\nالاستعداد للسفاري بعربيات 4×4 للصحراء الغربية\nالتزحلق على الرمال ومشاهدة الغروب من أعلى نقطة بالصحراء\nتناول العشاء مع السواق بنقطة الشاي البدوي",
                            'en' => "Breakfast at the hotel\nVisit the ancient Oracle Temple of Amun\nVisit Alexander's coronation hall and the Mountain of the Dead\nGet ready for a 4x4 safari into the Western Desert\nSandboarding and sunset from the highest dune\nDinner with the drivers at a Bedouin tea stop",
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
                'accommodations' => [
                    [
                        'title' => ['ar' => 'الإقامة الاقتصادية', 'en' => 'Economy Stay'],
                        'details' => [
                            'ar' => 'إقامة بسيطة ومريحة في نزل محلي بقلب الواحة، تكييف هواء وإفطار يومي.',
                            'en' => 'Simple, comfortable stay at a local guesthouse in the heart of the oasis, with air conditioning and daily breakfast.',
                        ],
                    ],
                    [
                        'title' => ['ar' => 'الإقامة الأساسية', 'en' => 'Standard Stay'],
                        'details' => [
                            'ar' => 'إقامة في نزل بيئي (Eco-Lodge) بطراز سيوي تقليدي، مع تكييف هواء وإفطار يومي وحديقة خاصة.',
                            'en' => 'Stay at a traditional Siwan-style eco-lodge, with air conditioning, daily breakfast, and a private garden.',
                        ],
                    ],
                    [
                        'title' => ['ar' => 'الإقامة المميزة', 'en' => 'Premium Stay'],
                        'details' => [
                            'ar' => 'إقامة مميزة بنزل بيئي مطل على الواحة مع حمام سباحة طبيعي، إفطار وعشاء يوميًا وخدمة استقبال خاصة.',
                            'en' => 'Premium stay at an eco-lodge overlooking the oasis with a natural swimming pool, daily breakfast and dinner, and a private welcome service.',
                        ],
                    ],
                ],
                'is_featured' => true,
                'stars' => 4,
                'rating' => 5,
                'review_count' => 128,
                'has_aqua_park' => false,
                'is_all_inclusive' => true,
                'is_beachfront' => false,
                'is_kids_friendly' => true,
                'is_day_use' => false,
            ]
        );
    }
}
