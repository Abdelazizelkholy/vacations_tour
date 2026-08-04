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
                'title' => 'رحلة سيوة',
                'destination' => 'واحة سيوة، مطروح',
                'image_path' => 'packages/siwa-1.jpg',
                'gallery' => ['packages/siwa-1.jpg', 'packages/siwa-2.jpg'],
                'price' => 5200,
                'price_type' => 'per_person',
                'duration_text' => '4 أيام / 3 ليالي',
                'schedules' => [
                    ['day' => 'thursday', 'duration_text' => '4 أيام / 3 ليالي'],
                    ['day' => 'sunday', 'duration_text' => '4 أيام / 3 ليالي'],
                ],
                'room_types' => [
                    ['name' => 'غرفة ستاندرد مطلة على الحديقة', 'extra_price' => 0],
                    ['name' => 'غرفة سوبريور مطلة على حمام السباحة', 'extra_price' => 250],
                    ['name' => 'غرفة سوبريور مطلة على الواحة', 'extra_price' => 350],
                ],
                'description' => 'رحلة 4 أيام / 3 ليالي إلى واحة سيوة الساحرة، تجمع بين استكشاف المعالم التاريخية والاستمتاع بالطبيعة الصحراوية والعيون الطبيعية الساخنة.',
                'itinerary' => [
                    ['day_label' => 'اليوم الأول', 'details' => "الوصول لسيوة\nالتحرك للفندق واستلام الغرف\nزيارة قلعة شالي\nالتوجه لجزيرة فطناس لمشاهدة أروع منظر للغروب\nتناول العشاء من أشهر المأكولات السيوية\nالاستمتاع بنبع العيون الطبيعية الساخنة وسهرة سيوية"],
                    ['day_label' => 'اليوم الثاني', 'details' => "الإفطار صباحًا بالفندق\nزيارة كهف الملح (اختياري)\nزيارة البحيرات المالحة والاستمتاع بالطفو على الماء في البحر الميت المصري\nالتحرك لمشاهدة الغروب من إحدى أجمل جزر سيوة\nالذهاب للسوق لشراء الهدايا التذكارية مثل التمر والزيتون والعسل"],
                    ['day_label' => 'اليوم الثالث', 'details' => "الإفطار بالفندق\nزيارة معبد أوراكل القديم في آمون\nزيارة قاعة تتويج الإسكندر ومقبرة جبل الموتى\nالاستعداد للسفاري بعربيات 4×4 للصحراء الغربية\nالتزحلق على الرمال ومشاهدة الغروب من أعلى نقطة بالصحراء\nتناول العشاء مع السواق بنقطة الشاي البدوي"],
                    ['day_label' => 'اليوم الرابع', 'details' => "الإفطار صباحًا\nالعودة للمدينة وجولة حرة بالسوق\nالتحرك للقاهرة ظهرًا"],
                ],
                'accommodations' => [
                    ['title' => 'الإقامة الاقتصادية', 'details' => 'إقامة بسيطة ومريحة في نزل محلي بقلب الواحة، تكييف هواء وإفطار يومي.'],
                    ['title' => 'الإقامة الأساسية', 'details' => 'إقامة في نزل بيئي (Eco-Lodge) بطراز سيوي تقليدي، مع تكييف هواء وإفطار يومي وحديقة خاصة.'],
                    ['title' => 'الإقامة المميزة', 'details' => 'إقامة مميزة بنزل بيئي مطل على الواحة مع حمام سباحة طبيعي، إفطار وعشاء يوميًا وخدمة استقبال خاصة.'],
                ],
                'is_featured' => true,
                'stars' => 4,
                'has_aqua_park' => false,
                'is_all_inclusive' => true,
                'is_beachfront' => false,
                'is_kids_friendly' => true,
                'is_day_use' => false,
            ]
        );
    }
}
