<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'slug' => 'dahab',
                'name' => ['ar' => 'دهب', 'en' => 'Dahab'],
                'image' => 'packages/cat-dahab.jpg',
                'description' => ['ar' => 'مدينة ساحلية هادئة على البحر الأحمر.', 'en' => 'A relaxed coastal town on the Red Sea.'],
            ],
            [
                'slug' => 'ain-sokhna',
                'name' => ['ar' => 'العين السخنة', 'en' => 'Ain Sokhna'],
                'image' => 'packages/cat-ain-sokhna.jpg',
                'description' => ['ar' => 'أقرب وجهة شاطئية للقاهرة.', 'en' => 'The closest beach destination to Cairo.'],
            ],
            [
                'slug' => 'sharm',
                'name' => ['ar' => 'شرم الشيخ', 'en' => 'Sharm El Sheikh'],
                'image' => 'packages/cat-sharm.jpg',
                'description' => ['ar' => 'الغوص والمنتجعات على ساحل سيناء.', 'en' => 'Diving and resorts on the Sinai coast.'],
            ],
            [
                'slug' => 'siwa',
                'name' => ['ar' => 'سيوة', 'en' => 'Siwa'],
                'image' => 'packages/siwa-1.jpg',
                'description' => ['ar' => 'واحة صحراوية بها عيون مياه طبيعية.', 'en' => 'A desert oasis with natural springs.'],
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category + ['kind' => Category::KIND_NORMAL, 'is_active' => true]);
        }

        Category::updateOrCreate(
            ['slug' => 'featured'],
            [
                'kind' => Category::KIND_FEATURED,
                'name' => ['ar' => 'باقات مميزة', 'en' => 'Featured Packages'],
                'image' => 'packages/sea.jpg',
                'is_active' => true,
            ]
        );

        Category::updateOrCreate(
            ['slug' => 'day-use'],
            [
                'kind' => Category::KIND_DAY_USE,
                'name' => ['ar' => 'داي يوز', 'en' => 'Day Use'],
                'is_active' => true,
            ]
        );
    }
}
