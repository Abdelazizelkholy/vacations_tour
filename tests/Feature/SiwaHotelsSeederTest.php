<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Package;
use App\Models\PastTrip;
use App\Models\Setting;
use App\Models\Testimonial;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LaunchSiwaSeeder;
use Database\Seeders\PackageSeeder;
use Database\Seeders\PastTripSeeder;
use Database\Seeders\SiwaHotelsSeeder;
use Database\Seeders\TestimonialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiwaHotelsSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seasons in the seeder are for the 2026/27 winter; pin "today" to a Sunday inside it.
        $this->travelTo('2026-12-13 12:00:00');

        Setting::setMany(['payment_online_enabled' => false, 'payment_instapay_enabled' => false, 'payment_bank_enabled' => false]);

        $this->seed([CategorySeeder::class, PackageSeeder::class]);
    }

    private function trip(string $hotelSlug): Package
    {
        return Package::with(['hotels', 'departures'])->where('slug', 'siwa-'.$hotelSlug)->firstOrFail();
    }

    private function book(string $hotelSlug, string $date, array $overrides = [])
    {
        $trip = $this->trip($hotelSlug);
        $departure = $trip->departures->first(fn ($departure) => $departure->departure_date->toDateString() === $date);

        return $this->postJson(route('bookings.store'), $overrides + [
            'package_id' => $trip->id,
            'package_hotel_id' => $trip->hotels->sole()->id,
            'package_departure_id' => $departure?->id,
            'customer_name' => 'Test Customer',
            'phone_number' => '01000000000',
            'adults_count' => 2,
            'children_count' => 0,
        ]);
    }

    public function test_seeds_one_trip_per_hotel_without_duplicating_on_rerun(): void
    {
        $this->seed(PackageSeeder::class);

        $this->assertSame(9, Package::count());
        $this->assertEqualsCanonicalizing(SiwaHotelsSeeder::tripSlugs(), Package::pluck('slug')->all());

        $palace = $this->trip('siwa-palace');
        $this->assertSame('رحلة سيوة - فندق سيوة بالاس', $palace->title['ar']);
        $this->assertSame('Siwa Trip – Siwa Palace', $palace->title['en']);
        $this->assertCount(1, $palace->hotels);
        $this->assertCount(5, $palace->extras);
        $this->assertSame(6500.0, $palace->startingPrice());
        $this->assertTrue($palace->departures->every(fn ($departure) => $departure->departure_date->isThursday() || $departure->departure_date->isSunday()));
        // Every Thursday and Sunday from tomorrow until 4 Feb: Kenoz is priced all season → 17 Dec … 4 Feb.
        $kenozDates = $this->trip('kenoz-shali')->departures->map->departure_date->map->toDateString();
        $this->assertSame(['2026-12-17', '2026-12-20'], $kenozDates->take(2)->all());
        $this->assertSame('2027-02-04', $kenozDates->last());
        $this->assertCount(15, $kenozDates);
        $this->assertSame('2027-02-04', Package::with('departures')->get()->flatMap->departures->max('departure_date')->toDateString());

        // Main photos are Siwa scenery (rotated cover per trip); hotel photos stay on the hotel.
        $this->assertEqualsCanonicalizing(SiwaHotelsSeeder::SCENIC_GALLERY, $palace->gallery);
        // Homepage card = the hotel's photo; a hotel without photos falls back to the Siwa scenery.
        $this->assertStringStartsWith('hotels/siwa/siwa-palace-', $palace->image_path);
        $this->assertContains($this->trip('happy-oasis')->image_path, SiwaHotelsSeeder::SCENIC_GALLERY);
        $this->assertStringStartsWith('hotels/siwa/siwa-palace-', $palace->hotels->sole()->gallery[0]);
        $this->assertCount(8, $this->trip('agbenshal')->hotels->sole()->gallery);

        // Dream Lodge only has prices until New Year.
        $this->assertSame(['2026-12-17', '2026-12-20', '2026-12-24', '2026-12-27', '2026-12-31'], $this->trip('dream-lodge')->departures->map->departure_date->map->toDateString()->all());
        // Happy Oasis is closed over Christmas / New Year.
        $this->assertNotContains('2026-12-31', $this->trip('happy-oasis')->departures->map->departure_date->map->toDateString()->all());

        $this->get(route('packages.show', $palace))->assertOk()->assertSee('سيوة بالاس')->assertSee('سفاري بحر الرمال وساند بوردنج');
        $this->get(route('bookings.create', $palace))->assertOk();
        $this->get(route('home'))->assertOk()->assertSee('رحلة سيوة - فندق بريزي آيلاند');
    }

    public function test_launch_seeder_wipes_old_data_and_keeps_only_siwa_trips_in_both_languages(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('local')->put('receipts/old.jpg', 'x');

        $this->seed([TestimonialSeeder::class, PastTripSeeder::class]);
        $dahab = Category::where('slug', 'dahab')->firstOrFail();
        $dahab->packages()->create(['title' => ['ar' => 'قديمة'], 'slug' => 'old-dahab', 'destination' => ['ar' => 'دهب'], 'description' => ['ar' => 'x'], 'image_path' => 'x.jpg', 'price' => 1, 'price_type' => 'per_person']);
        Package::create(['category_id' => Category::where('slug', 'siwa')->value('id'), 'title' => ['ar' => 'رحلة سيوة القديمة'], 'slug' => 'siwa-oasis-trip-4-days', 'destination' => ['ar' => 'سيوة'], 'description' => ['ar' => 'x'], 'image_path' => 'x.jpg', 'price' => 1, 'price_type' => 'per_person']);
        $this->book('siwa-palace', '2026-12-17')->assertOk();
        Contact::create(['name' => 'x', 'email' => 'x@example.com', 'phone' => '0100', 'subject' => 'x', 'message' => 'x']);

        $this->seed(LaunchSiwaSeeder::class);

        $this->assertSame(['siwa'], Category::pluck('slug')->all());
        $this->assertEqualsCanonicalizing(SiwaHotelsSeeder::tripSlugs(), Package::pluck('slug')->all());
        $this->assertSame(0, Booking::count() + Contact::count() + Testimonial::count() + PastTrip::count());
        Storage::disk('local')->assertMissing('receipts/old.jpg');
        Storage::disk('public')->assertExists([...SiwaHotelsSeeder::SCENIC_GALLERY, 'hotels/siwa/agbenshal-8.jpg']);

        $packages = Package::with(['hotels', 'extras', 'category'])->get();
        $this->assertSame('Siwa', $packages->first()->category->name['en']);
        $this->assertSame('packages/siwa-salt-lake-1.jpg', $packages->first()->category->image);

        // Every bilingual field has its English text.
        foreach ($packages as $package) {
            foreach (['title', 'destination', 'description', 'duration_text'] as $field) {
                $this->assertNotEmpty($package->{$field}['en'] ?? null, "{$package->slug}.$field");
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
        }

        $this->get('/lang/en');
        $this->get(route('packages.show', $this->trip('siwa-palace')))->assertOk()->assertSee('Siwa Trip – Siwa Palace');
        $this->get(route('home'))->assertOk()->assertSee('Siwa Trip – Breezy Island');
    }

    public function test_hotel_price_follows_the_trip_date_season(): void
    {
        $this->book('siwa-palace', '2026-12-17')->assertOk();
        $this->book('siwa-palace', '2026-12-31')->assertOk();
        $this->book('siwa-palace', '2026-12-31', ['occupancy' => 'single', 'adults_count' => 1])->assertOk();
        // Christmas flyer prices.
        $this->book('agbenshal', '2026-12-31')->assertOk();
        $this->book('dream-lodge', '2026-12-31', ['occupancy' => 'single', 'adults_count' => 1])->assertOk();

        $this->assertSame(
            [13000.0, 14000.0, 9600.0, 11000.0, 7600.0],
            Booking::orderBy('id')->pluck('estimated_total')->map(fn ($total) => (float) $total)->all(),
        );
        $this->assertSame('single', Booking::latest('id')->first()->occupancy);
    }

    public function test_unavailable_hotel_or_single_room_is_rejected(): void
    {
        // A date the admin adds by hand inside Happy Oasis' closed period (Christmas) still can't be booked.
        $this->trip('happy-oasis')->departures()->create(['departure_date' => '2026-12-31', 'seats' => 50]);
        $this->book('happy-oasis', '2026-12-31')->assertUnprocessable()->assertJsonValidationErrors('package_hotel_id');

        // Breezy Island: Christmas/New Year is double only.
        $this->book('breezy-island', '2026-12-31', ['occupancy' => 'single'])->assertUnprocessable()->assertJsonValidationErrors('occupancy');

        $this->assertSame(0, Booking::count());
    }

    public function test_per_person_room_upgrade_is_charged_per_adult(): void
    {
        $this->trip('siwa-palace')->hotels->sole()->update(['room_types' => [['name' => ['ar' => 'سويت'], 'extra_price' => 1000, 'per_person' => true]]]);

        $this->book('siwa-palace', '2026-12-17', ['room_type' => 'سويت'])->assertOk();

        // 2 × 6500 + 1000 / night × 3 nights × 2 adults.
        $this->assertEquals(19000, Booking::sole()->estimated_total);
    }
}
