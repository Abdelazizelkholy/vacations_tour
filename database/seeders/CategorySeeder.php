<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Dahab', 'slug' => 'dahab', 'description' => 'Relaxed beach town on the Red Sea coast.'],
            ['name' => 'Ain Sokhna', 'slug' => 'ain-sokhna', 'description' => 'Closest beach getaway from Cairo.'],
            ['name' => 'Sharm El Sheikh', 'slug' => 'sharm', 'description' => 'Diving and resorts on the Sinai coast.'],
            ['name' => 'Siwa', 'slug' => 'siwa', 'description' => 'Desert oasis with natural springs.'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category + ['is_active' => true]);
        }
    }
}
