<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Package;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PackageSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            ['category' => 'dahab', 'title' => 'Dahab Lagoon Getaway', 'destination' => 'Dahab, South Sinai', 'price' => 3500, 'price_type' => 'per_night', 'duration_text' => '3 Days / 2 Nights', 'is_featured' => true],
            ['category' => 'dahab', 'title' => 'Blue Hole Diving Trip', 'destination' => 'Dahab, South Sinai', 'price' => 1200, 'price_type' => 'per_person', 'duration_text' => 'Day Trip', 'is_featured' => false],
            ['category' => 'ain-sokhna', 'title' => 'Sokhna Weekend Escape', 'destination' => 'Ain Sokhna, Suez', 'price' => 2800, 'price_type' => 'per_night', 'duration_text' => '2 Days / 1 Night', 'is_featured' => true],
            ['category' => 'ain-sokhna', 'title' => 'Family Beach Resort Stay', 'destination' => 'Ain Sokhna, Suez', 'price' => 4200, 'price_type' => 'per_night', 'duration_text' => '4 Days / 3 Nights', 'is_featured' => false],
            ['category' => 'sharm', 'title' => 'Sharm All-Inclusive Resort', 'destination' => 'Sharm El Sheikh, South Sinai', 'price' => 6500, 'price_type' => 'per_night', 'duration_text' => '5 Days / 4 Nights', 'is_featured' => true],
            ['category' => 'sharm', 'title' => 'Ras Mohammed Snorkeling', 'destination' => 'Sharm El Sheikh, South Sinai', 'price' => 900, 'price_type' => 'per_person', 'duration_text' => 'Day Trip', 'is_featured' => false],
            ['category' => 'siwa', 'title' => 'Siwa Oasis Desert Tour', 'destination' => 'Siwa Oasis, Matrouh', 'price' => 5200, 'price_type' => 'per_person', 'duration_text' => '3 Days / 2 Nights', 'is_featured' => true],
            ['category' => 'siwa', 'title' => 'Great Sand Sea Safari', 'destination' => 'Siwa Oasis, Matrouh', 'price' => 1800, 'price_type' => 'per_person', 'duration_text' => 'Day Trip', 'is_featured' => false],
        ];

        foreach ($packages as $package) {
            $category = Category::where('slug', $package['category'])->first();

            Package::updateOrCreate(
                ['slug' => Str::slug($package['title'])],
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
                    'description' => 'Enjoy a memorable trip to '.$package['destination'].' with comfortable stays and guided experiences included.',
                    'accommodation_details' => 'Comfortable beachfront accommodation with air conditioning, daily breakfast, and easy access to '.$package['destination'].'\'s main attractions.',
                    'is_featured' => $package['is_featured'],
                ]
            );
        }
    }
}
