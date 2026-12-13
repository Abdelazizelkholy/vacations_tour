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

        $this->assertSame(28, Package::count());
        $this->assertEqualsCanonicalizing(SiwaHotelsSeeder::tripSlugs(), Package::pluck('slug')->all());

        $medur = $this->trip('medur');
        $this->assertSame('رحلة سيوة - فندق ميدور', $medur->title['ar']);
        $this->assertSame('Siwa Trip – Medur', $medur->title['en']);
        $this->assertCount(1, $medur->hotels);
        $this->assertCount(5, $medur->extras);
        $this->assertSame(7500.0, $medur->startingPrice());
        $this->assertTrue($medur->departures->every(fn ($departure) => $departure->departure_date->isThursday()));
        // Medur is closed over the last December weekends / New Year → no 17, 24, 31 Dec trips.
        $this->assertSame('2027-01-07', $medur->departures->first()->departure_date->toDateString());

        // Dream Lodge only has prices until New Year → the 17, 24 and 31 Dec trips.
        $this->assertSame(['2026-12-17', '2026-12-24', '2026-12-31'], $this->trip('dream-lodge')->departures->map->departure_date->map->toDateString()->all());

        // Christmas-only, breakfast-only stay: just the New Year trip.
        $tibrar = $this->trip('tibrar-siwa');
        $this->assertSame(['2026-12-31'], $tibrar->departures->map->departure_date->map->toDateString()->all());
        $this->assertStringContainsString('الإقامة بالفطار فقط', $tibrar->description['ar']);
        $this->assertStringNotContainsString('3 dinners', $tibrar->description['en']);
        $this->assertStringContainsString('3 dinners', $medur->description['en']);
        $this->assertSame('رحلة سيوة - كامب الدكرور', $this->trip('dakrour-camp')->title['ar']);

        $this->get(route('packages.show', $medur))->assertOk()->assertSee('ميدور')->assertSee('سفاري بحر الرمال وساند بوردنج');
        $this->get(route('bookings.create', $medur))->assertOk();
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
        Storage::disk('public')->assertExists(['packages/siwa-1.jpg', 'hotels/siwa/medur-1.jpg']);

        $packages = Package::with(['hotels', 'extras', 'category'])->get();
        $this->assertSame('Siwa', $packages->first()->category->name['en']);
        $this->assertCount(8, $this->trip('medur')->gallery);
        $this->assertSame('hotels/siwa/medur-1.jpg', $this->trip('medur')->image_path);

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
        $this->book('taghaghen-lake-view', '2026-12-31', ['occupancy' => 'single', 'adults_count' => 1])->assertOk();

        $this->assertSame(
            [13000.0, 14000.0, 9600.0, 11000.0, 15000.0],
            Booking::orderBy('id')->pluck('estimated_total')->map(fn ($total) => (float) $total)->all(),
        );
        $this->assertSame('single', Booking::latest('id')->first()->occupancy);
    }

    public function test_unavailable_hotel_or_single_room_is_rejected(): void
    {
        // A date the admin adds by hand inside Medur's closed period still can't be booked.
        $this->trip('medur')->departures()->create(['departure_date' => '2026-12-24', 'seats' => 50]);
        $this->book('medur', '2026-12-24')->assertUnprocessable()->assertJsonValidationErrors('package_hotel_id');

        // Breezy Island: Christmas/New Year is double only.
        $this->book('breezy-island', '2026-12-31', ['occupancy' => 'single'])->assertUnprocessable()->assertJsonValidationErrors('occupancy');

        $this->assertSame(0, Booking::count());
    }

    public function test_per_person_room_upgrade_is_charged_per_adult(): void
    {
        $this->book('taghaghen-rooftop', '2026-12-17', ['room_type' => 'سويت'])->assertOk();

        // 2 × 7000 + 1000 / night × 3 nights × 2 adults.
        $this->assertEquals(20000, Booking::sole()->estimated_total);
    }
}
