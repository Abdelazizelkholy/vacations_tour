<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Package;
use App\Models\PastTrip;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Go-live reset: DELETES all bookings (and uploaded receipts), contact
 * messages, testimonials, past trips, and every category/package except Siwa,
 * then (re)creates the Siwa category + the live Siwa package (hotels, prices,
 * extras, dates) and copies its photos onto the public disk.
 *
 * Admin users and payment settings are kept.
 *
 *   php artisan db:seed --class=LaunchSiwaSeeder --force
 */
class LaunchSiwaSeeder extends Seeder
{
    private const SIWA_PACKAGE = 'siwa-oasis-trip-4-days';

    public function run(): void
    {
        $this->copyImages();

        DB::transaction(function () {
            Booking::query()->delete();
            Contact::query()->delete();
            Testimonial::query()->delete();
            PastTrip::query()->delete();

            // Deleting a category cascades to its packages (and their hotels/dates/extras).
            Package::where('slug', '!=', self::SIWA_PACKAGE)->get()->each->delete();
            Category::where('slug', '!=', 'siwa')->get()->each->delete();

            // Old demo dates; SiwaHotelsSeeder adds the weekly Thursday trips again.
            Package::where('slug', self::SIWA_PACKAGE)->first()?->departures()->delete();

            Category::updateOrCreate(['slug' => 'siwa'], [
                'kind' => Category::KIND_NORMAL,
                'name' => ['ar' => 'سيوة', 'en' => 'Siwa'],
                'description' => ['ar' => 'واحة صحراوية بها عيون مياه طبيعية.', 'en' => 'A desert oasis with natural springs.'],
                'image' => 'packages/siwa-1.jpg',
                'is_active' => true,
            ]);

            $this->call(PackageSeeder::class);
        });

        Storage::disk('local')->deleteDirectory('receipts');
    }

    /**
     * Copy database/seeders/images/** onto the public disk (same relative paths).
     */
    private function copyImages(): void
    {
        $source = database_path('seeders/images');
        $disk = Storage::disk('public');

        foreach (File::allFiles($source) as $file) {
            $path = str_replace('\\', '/', $file->getRelativePathname());

            if (! $disk->exists($path) || $disk->size($path) !== $file->getSize()) {
                $disk->put($path, File::get($file->getPathname()));
            }
        }
    }
}
