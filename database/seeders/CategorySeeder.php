<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'دهب', 'slug' => 'dahab', 'description' => 'مدينة ساحلية هادئة على البحر الأحمر.'],
            ['name' => 'العين السخنة', 'slug' => 'ain-sokhna', 'description' => 'أقرب وجهة شاطئية للقاهرة.'],
            ['name' => 'شرم الشيخ', 'slug' => 'sharm', 'description' => 'الغوص والمنتجعات على ساحل سيناء.'],
            ['name' => 'سيوة', 'slug' => 'siwa', 'description' => 'واحة صحراوية بها عيون مياه طبيعية.'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category + ['is_active' => true]);
        }
    }
}
