<?php

namespace Tests\Feature;

use App\Models\Package;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PackageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiwaHotelsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeds_siwa_hotels_extras_and_dates_without_duplicating_on_rerun(): void
    {
        $this->seed([CategorySeeder::class, PackageSeeder::class]);
        $this->seed(PackageSeeder::class);

        $package = Package::where('slug', 'siwa-oasis-trip-4-days')->firstOrFail();

        $this->assertCount(3, $package->hotels);
        $this->assertCount(3, $package->extras);
        $this->assertCount(6, $package->upcomingDepartures);
        $this->assertEquals(4200, $package->startingPrice());
        $this->assertNull($package->room_types);
        $this->assertCount(3, $package->roomTypesFor($package->hotels->last()));

        $this->get(route('packages.show', $package))->assertOk()->assertSee('منتجع الكثبان الفاخر')->assertSee('سفاري 4×4 خاصة');
        $this->get(route('bookings.create', $package))->assertOk();
    }
}
