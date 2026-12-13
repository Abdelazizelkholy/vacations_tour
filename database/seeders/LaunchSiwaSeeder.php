<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Package;
use App\Models\PackageDeparture;
use App\Models\PastTrip;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Go-live reset: DELETES all bookings (and uploaded receipts), contact
 * messages, testimonials, past trips, and every category/package except the
 * Siwa ones, then (re)creates the Siwa category + one live Siwa trip per hotel
 * (prices, extras, dates — see SiwaHotelsSeeder) and copies the photos onto
 * the public disk.
 *
 * Admin users and payment settings are kept.
 *
 *   php artisan db:seed --class=LaunchSiwaSeeder --force
 */
class LaunchSiwaSeeder extends Seeder
{
    public function run(): void
    {
        $this->copyImages();

        DB::transaction(function () {
            Booking::query()->delete();
            Contact::query()->delete();
            Testimonial::query()->delete();
            PastTrip::query()->delete();

            // Only the per-hotel Siwa trips stay (deleting a package/category cascades to its hotels/dates/extras).
            Package::whereNotIn('slug', SiwaHotelsSeeder::tripSlugs())->get()->each->delete();
            Category::where('slug', '!=', 'siwa')->get()->each->delete();

            // Old dates; SiwaHotelsSeeder adds the weekly Thursday trips again.
            PackageDeparture::query()->delete();

            Category::updateOrCreate(['slug' => 'siwa'], [
                'kind' => Category::KIND_NORMAL,
                'name' => ['ar' => 'سيوة', 'en' => 'Siwa'],
                'description' => ['ar' => 'واحة صحراوية بها عيون مياه طبيعية.', 'en' => 'A desert oasis with natural springs.'],
                'image' => 'packages/siwa-salt-lake-1.jpg',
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
