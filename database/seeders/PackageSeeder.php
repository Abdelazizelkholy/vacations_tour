<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Package;
use Illuminate\Database\Seeder;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            ['category' => 'dahab', 'slug' => 'dahab-lagoon-getaway', 'title' => 'منتجع لاجون دهب', 'destination' => 'دهب، جنوب سيناء', 'price' => 3500, 'price_type' => 'per_night', 'duration_text' => '3 أيام / ليلتين', 'is_featured' => true, 'stars' => 4, 'has_aqua_park' => false, 'is_all_inclusive' => true, 'is_beachfront' => true, 'is_kids_friendly' => true, 'is_day_use' => false],
            ['category' => 'dahab', 'slug' => 'blue-hole-diving-trip', 'title' => 'رحلة غوص البلوهول', 'destination' => 'دهب، جنوب سيناء', 'price' => 1200, 'price_type' => 'per_person', 'duration_text' => 'رحلة يومية', 'is_featured' => false, 'stars' => 3, 'has_aqua_park' => false, 'is_all_inclusive' => false, 'is_beachfront' => false, 'is_kids_friendly' => false, 'is_day_use' => true],
            ['category' => 'ain-sokhna', 'slug' => 'sokhna-weekend-escape', 'title' => 'إجازة نهاية الأسبوع بالسخنة', 'destination' => 'العين السخنة، السويس', 'price' => 2800, 'price_type' => 'per_night', 'duration_text' => 'يومين / ليلة', 'is_featured' => true, 'stars' => 4, 'has_aqua_park' => true, 'is_all_inclusive' => true, 'is_beachfront' => true, 'is_kids_friendly' => true, 'is_day_use' => false],
            ['category' => 'ain-sokhna', 'slug' => 'family-beach-resort-stay', 'title' => 'منتجع عائلي على الشاطئ', 'destination' => 'العين السخنة، السويس', 'price' => 4200, 'price_type' => 'per_night', 'duration_text' => '4 أيام / 3 ليالي', 'is_featured' => false, 'stars' => 5, 'has_aqua_park' => true, 'is_all_inclusive' => true, 'is_beachfront' => true, 'is_kids_friendly' => true, 'is_day_use' => false],
            ['category' => 'sharm', 'slug' => 'sharm-all-inclusive-resort', 'title' => 'منتجع شرم الشيخ الشامل', 'destination' => 'شرم الشيخ، جنوب سيناء', 'price' => 6500, 'price_type' => 'per_night', 'duration_text' => '5 أيام / 4 ليالي', 'is_featured' => true, 'stars' => 5, 'has_aqua_park' => true, 'is_all_inclusive' => true, 'is_beachfront' => true, 'is_kids_friendly' => false, 'is_day_use' => false],
            ['category' => 'sharm', 'slug' => 'ras-mohammed-snorkeling', 'title' => 'رحلة سنوركل رأس محمد', 'destination' => 'شرم الشيخ، جنوب سيناء', 'price' => 900, 'price_type' => 'per_person', 'duration_text' => 'رحلة يومية', 'is_featured' => false, 'stars' => 3, 'has_aqua_park' => false, 'is_all_inclusive' => false, 'is_beachfront' => false, 'is_kids_friendly' => false, 'is_day_use' => true],
            ['category' => 'siwa', 'slug' => 'siwa-oasis-desert-tour', 'title' => 'جولة صحراء واحة سيوة', 'destination' => 'واحة سيوة، مطروح', 'price' => 5200, 'price_type' => 'per_person', 'duration_text' => '3 أيام / ليلتين', 'is_featured' => true, 'stars' => 4, 'has_aqua_park' => false, 'is_all_inclusive' => true, 'is_beachfront' => false, 'is_kids_friendly' => true, 'is_day_use' => false],
            ['category' => 'siwa', 'slug' => 'great-sand-sea-safari', 'title' => 'رحلة سفاري بحر الرمال العظيم', 'destination' => 'واحة سيوة، مطروح', 'price' => 1800, 'price_type' => 'per_person', 'duration_text' => 'رحلة يومية', 'is_featured' => false, 'stars' => 2, 'has_aqua_park' => false, 'is_all_inclusive' => false, 'is_beachfront' => false, 'is_kids_friendly' => false, 'is_day_use' => true],
        ];

        $roomTypes = [
            ['name' => 'غرفة ستاندرد مطلة على حمام السباحة', 'extra_price' => 150],
            ['name' => 'غرفة سوبريور مطلة على الحديقة', 'extra_price' => 250],
            ['name' => 'غرفة سوبريور مطلة على حمام السباحة', 'extra_price' => 350],
        ];

        foreach ($packages as $package) {
            $category = Category::where('slug', $package['category'])->first();

            Package::updateOrCreate(
                ['slug' => $package['slug']],
                [
                    'category_id' => $category->id,
                    'title' => $package['title'],
                    'destination' => $package['destination'],
                    'image_path' => 'packages/sea.jpg',
                    'gallery' => ['packages/sea.jpg', 'packages/sea-2.jpg'],
                    'price' => $package['price'],
                    'price_type' => $package['price_type'],
                    'duration_text' => $package['duration_text'],
                    'schedules' => [
                        ['day' => 'thursday', 'duration_text' => $package['duration_text']],
                        ['day' => 'sunday', 'duration_text' => $package['duration_text']],
                    ],
                    'room_types' => $package['is_day_use'] ? null : $roomTypes,
                    'description' => 'استمتع برحلة لا تُنسى إلى '.$package['destination'].' مع إقامة مريحة وتجارب مصحوبة بمرشدين.',
                    'itinerary' => $package['slug'] === 'siwa-oasis-desert-tour' ? [
                        ['day_label' => 'اليوم الأول', 'details' => "الوصول لسيوة\nالتحرك للفندق واستلام الغرف\nزيارة قلعة شالي\nالتوجه لجزيرة فطناس لمشاهدة الغروب\nالعشاء من أشهر المأكولات السيوية\nالاستمتاع بنبع العيون الطبيعية الساخنة"],
                        ['day_label' => 'اليوم الثاني', 'details' => "الإفطار صباحًا بالفندق\nزيارة كهف الملح (اختياري)\nزيارة البحيرات المالحة والطفو في البحر الميت المصري\nمشاهدة الغروب من أحد أجمل جزر سيوة\nزيارة السوق لشراء الهدايا التذكارية"],
                    ] : null,
                    'accommodations' => [
                        ['title' => 'الإقامة الأساسية', 'details' => 'إقامة مريحة على الشاطئ مع تكييف هواء وإفطار يومي وسهولة الوصول لأهم معالم '.$package['destination'].'.'],
                    ],
                    'is_featured' => $package['is_featured'],
                    'stars' => $package['stars'],
                    'has_aqua_park' => $package['has_aqua_park'],
                    'is_all_inclusive' => $package['is_all_inclusive'],
                    'is_beachfront' => $package['is_beachfront'],
                    'is_kids_friendly' => $package['is_kids_friendly'],
                    'is_day_use' => $package['is_day_use'],
                ]
            );
        }
    }
}
