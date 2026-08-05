<?php

namespace Database\Seeders;

use App\Models\PastTrip;
use Illuminate\Database\Seeder;

class PastTripSeeder extends Seeder
{
    public function run(): void
    {
        $trips = [
            [
                'slug' => 'siwa-2026-04',
                'destination' => ['ar' => 'سيوة', 'en' => 'Siwa'],
                'trip_date' => '2026-04-10',
                'participants_count' => 18,
                'image' => 'packages/siwa-1.jpg',
                'gallery' => ['packages/siwa-2.jpg', 'packages/siwa-dakrour.jpg', 'packages/siwa-dunes.jpg'],
                'tag' => ['ar' => 'الأكثر طلبًا', 'en' => 'Most Popular'],
                'story' => [
                    'ar' => 'رحلة 4 أيام لواحة سيوة جمعت بين استكشاف قلعة شالي، سفاري في الصحراء الغربية، وليلة تحت النجوم قريب من العيون الطبيعية.',
                    'en' => 'A 4-day trip to the Siwa Oasis combining the Shali Fortress, a desert safari in the Western Desert, and a night under the stars near the natural springs.',
                ],
                'sort_order' => 1,
            ],
            [
                'slug' => 'dahab-2026-03',
                'destination' => ['ar' => 'دهب', 'en' => 'Dahab'],
                'trip_date' => '2026-03-05',
                'participants_count' => 12,
                'image' => 'packages/cat-dahab.jpg',
                'gallery' => ['packages/cat-dahab.jpg'],
                'tag' => null,
                'story' => [
                    'ar' => 'ويك إند على شاطئ دهب، بين الغطس في البحر الأحمر والاسترخاء على الشاطئ بعيد عن زحمة المدينة.',
                    'en' => 'A weekend on the Dahab coast, between diving in the Red Sea and relaxing on the beach away from the city rush.',
                ],
                'sort_order' => 2,
            ],
            [
                'slug' => 'sharm-el-sheikh-2026-01',
                'destination' => ['ar' => 'شرم الشيخ', 'en' => 'Sharm El Sheikh'],
                'trip_date' => '2026-01-20',
                'participants_count' => 22,
                'image' => 'packages/cat-sharm.jpg',
                'gallery' => ['packages/cat-sharm.jpg'],
                'tag' => ['ar' => 'رحلة جماعية', 'en' => 'Group Trip'],
                'story' => [
                    'ar' => 'رحلة جماعية لشرم الشيخ بالشتا، بين الغوص في المحميات المرجانية وجلسات بحرية في الغروب.',
                    'en' => 'A winter group trip to Sharm El Sheikh, between diving in the coral reserves and sunset beach sessions.',
                ],
                'sort_order' => 3,
            ],
        ];

        foreach ($trips as $trip) {
            PastTrip::updateOrCreate(
                ['slug' => $trip['slug']],
                $trip + ['is_active' => true]
            );
        }
    }
}
