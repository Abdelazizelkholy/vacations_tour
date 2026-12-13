<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Package;
use App\Models\PackageDeparture;
use App\Models\PackageHotel;
use App\Models\PastTrip;
use App\Models\Setting;
use App\Models\Testimonial;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LaunchSiwaSeeder;
use Database\Seeders\PackageSeeder;
use Database\Seeders\PastTripSeeder;
use Database\Seeders\TestimonialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiwaHotelsSeederTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'siwa-oasis-trip-4-days';

    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        // Seasons in the seeder are for the 2026/27 winter; pin "today" to a Sunday inside it.
        $this->travelTo('2026-12-13 12:00:00');

        Setting::setMany(['payment_online_enabled' => false, 'payment_instapay_enabled' => false, 'payment_bank_enabled' => false]);

        $this->seed([CategorySeeder::class, PackageSeeder::class]);
        $this->package = Package::where('slug', 'siwa-oasis-trip-4-days')->firstOrFail();
    }

    private function hotel(string $arabicName): PackageHotel
    {
        return $this->package->hotels->first(fn ($hotel) => $hotel->name['ar'] === $arabicName);
    }

    private function departure(string $date): PackageDeparture
    {
        return $this->package->departures->first(fn ($departure) => $departure->departure_date->toDateString() === $date);
    }

    private function book(PackageHotel $hotel, string $date, array $overrides = [])
    {
        return $this->postJson(route('bookings.store'), $overrides + [
            'package_id' => $this->package->id,
            'package_hotel_id' => $hotel->id,
            'package_departure_id' => $this->departure($date)->id,
            'customer_name' => 'Test Customer',
            'phone_number' => '01000000000',
            'adults_count' => 2,
            'children_count' => 0,
        ]);
    }

    public function test_seeds_siwa_hotels_extras_and_dates_without_duplicating_on_rerun(): void
    {
        $this->seed(PackageSeeder::class);
        $this->package->refresh();

        $this->assertCount(24, $this->package->hotels);
        $this->assertCount(5, $this->package->extras);
        $this->assertCount(13, $this->package->upcomingDepartures);
        $this->assertTrue($this->package->departures->every(fn ($departure) => $departure->departure_date->isThursday()));
        $this->assertEquals(4200, $this->package->startingPrice());
        $this->assertNull($this->package->room_types);

        $this->get(route('packages.show', $this->package))->assertOk()->assertSee('نور الواحة')->assertSee('سفاري بحر الرمال وساند بوردنج');
        $this->get(route('bookings.create', $this->package))->assertOk();
    }

    public function test_launch_seeder_wipes_old_data_and_keeps_only_siwa_in_both_languages(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('local')->put('receipts/old.jpg', 'x');

        $this->seed([TestimonialSeeder::class, PastTripSeeder::class]);
        $dahab = Category::where('slug', 'dahab')->firstOrFail();
        $dahab->packages()->create(['title' => ['ar' => 'قديمة'], 'slug' => 'old-dahab', 'destination' => ['ar' => 'دهب'], 'description' => ['ar' => 'x'], 'image_path' => 'x.jpg', 'price' => 1, 'price_type' => 'per_person']);
        $this->book($this->hotel('سيوة بالاس'), '2026-12-17')->assertOk();
        Contact::create(['name' => 'x', 'email' => 'x@example.com', 'phone' => '0100', 'subject' => 'x', 'message' => 'x']);

        $this->seed(LaunchSiwaSeeder::class);

        $this->assertSame(['siwa'], Category::pluck('slug')->all());
        $this->assertSame([self::SLUG], Package::pluck('slug')->all());
        $this->assertSame(0, Booking::count() + Contact::count() + Testimonial::count() + PastTrip::count());
        Storage::disk('local')->assertMissing('receipts/old.jpg');

        $package = Package::with(['hotels', 'extras', 'departures', 'category'])->sole();
        $this->assertCount(13, $package->departures);
        $this->assertSame('Siwa', $package->category->name['en']);
        Storage::disk('public')->assertExists(['packages/siwa-1.jpg', 'hotels/siwa/medur-1.jpg']);
        $this->assertCount(8, $package->hotels->first(fn ($hotel) => $hotel->name['ar'] === 'ميدور')->gallery);

        // Every bilingual field has its English text.
        foreach (['title', 'destination', 'description', 'duration_text'] as $field) {
            $this->assertNotEmpty($package->{$field}['en'] ?? null, "package.$field");
        }
        foreach ($package->itinerary as $day) {
            $this->assertNotEmpty($day['day_label']['en'] ?? null);
            $this->assertNotEmpty($day['details']['en'] ?? null);
        }
        foreach ($package->hotels as $hotel) {
            $this->assertNotEmpty($hotel->name['en'] ?? null, $hotel->name['ar']);
            $this->assertNotEmpty($hotel->description['en'] ?? null, $hotel->name['ar']);
            foreach ($hotel->room_types ?? [] as $room) {
                $this->assertNotEmpty($room['name']['en'] ?? null);
            }
        }
        foreach ($package->extras as $extra) {
            $this->assertNotEmpty($extra->title['en'] ?? null, $extra->title['ar']);
        }

        $this->get('/lang/en');
        $this->get(route('packages.show', $package))->assertOk()->assertSee('Siwa Trip – 4 Days / 3 Nights')->assertSee('Siwa Palace');
        $this->get(route('home'))->assertOk();
    }

    public function test_hotel_price_follows_the_trip_date_season(): void
    {
        $palace = $this->hotel('سيوة بالاس');

        $this->book($palace, '2026-12-17')->assertOk();
        $this->book($palace, '2026-12-31')->assertOk();
        $this->book($palace, '2026-12-31', ['occupancy' => 'single', 'adults_count' => 1])->assertOk();

        $this->assertSame(
            [13000.0, 14000.0, 9600.0],
            Booking::orderBy('id')->pluck('estimated_total')->map(fn ($total) => (float) $total)->all(),
        );
        $this->assertSame('single', Booking::latest('id')->first()->occupancy);
    }

    public function test_unavailable_hotel_or_single_room_is_rejected(): void
    {
        // Medur: not available over the last December weekends / New Year.
        $this->book($this->hotel('ميدور'), '2026-12-24')->assertUnprocessable()->assertJsonValidationErrors('package_hotel_id');
        // Dream Lodge: no price after 29 Dec.
        $this->book($this->hotel('دريم لودج'), '2027-01-07')->assertUnprocessable()->assertJsonValidationErrors('package_hotel_id');
        // Breezy Island: Christmas/New Year is double only.
        $this->book($this->hotel('بريزي آيلاند'), '2026-12-31', ['occupancy' => 'single'])->assertUnprocessable()->assertJsonValidationErrors('occupancy');

        $this->assertSame(0, Booking::count());
    }

    public function test_per_person_room_upgrade_is_charged_per_adult(): void
    {
        $this->book($this->hotel('طغاغين - غرف روف توب'), '2026-12-17', ['room_type' => 'سويت'])->assertOk();

        // 2 × 7000 + 1000 / night × 3 nights × 2 adults.
        $this->assertEquals(20000, Booking::sole()->estimated_total);
    }
}
