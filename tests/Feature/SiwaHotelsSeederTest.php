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

        // Prices in the seeder are for the 2026/27 season; pin "today" to a Sunday inside it.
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

        $this->assertSame(11, Package::count());
        $this->assertEqualsCanonicalizing(SiwaHotelsSeeder::tripSlugs(), Package::pluck('slug')->all());

        $medur = $this->trip('medur');
        $this->assertSame('رحلة سيوة - فندق ميدور', $medur->title['ar']);
        $this->assertSame('Siwa Trip – Medur', $medur->title['en']);
        $this->assertCount(1, $medur->hotels);
        $this->assertCount(5, $medur->extras);
        $this->assertSame(7500.0, $medur->startingPrice());

        // Every hotel is priced all season → every Thursday and Sunday from tomorrow until 4 Feb.
        foreach (Package::with('departures')->get() as $trip) {
            $dates = $trip->departures->map->departure_date;
            $this->assertTrue($dates->every(fn ($date) => $date->isThursday() || $date->isSunday()), $trip->slug);
            $dates = $dates->map->toDateString();
            $this->assertCount(15, $dates, $trip->slug);
            $this->assertSame(['2026-12-17', '2026-12-20'], $dates->take(2)->all());
            $this->assertSame('2027-02-04', $dates->last());
        }

        // Main photos are Siwa scenery; the homepage card is the hotel's photo, or scenery when it has none.
        $this->assertEqualsCanonicalizing(SiwaHotelsSeeder::SCENIC_GALLERY, $medur->gallery);
        $this->assertStringStartsWith('hotels/siwa/medur-', $medur->image_path);
        $this->assertContains($this->trip('ghaliet-ecolodge')->image_path, SiwaHotelsSeeder::SCENIC_GALLERY);
        $this->assertCount(8, $this->trip('agbenshal')->hotels->sole()->gallery);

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
        $this->book('medur', '2026-12-17')->assertOk();
        Contact::create(['name' => 'x', 'email' => 'x@example.com', 'phone' => '0100', 'subject' => 'x', 'message' => 'x']);

        $this->seed(LaunchSiwaSeeder::class);

        $this->assertSame(['siwa'], Category::pluck('slug')->all());
        $this->assertEqualsCanonicalizing(SiwaHotelsSeeder::tripSlugs(), Package::pluck('slug')->all());
        $this->assertSame(0, Booking::count() + Contact::count() + Testimonial::count() + PastTrip::count());
        Storage::disk('local')->assertMissing('receipts/old.jpg');
        Storage::disk('public')->assertExists([...SiwaHotelsSeeder::SCENIC_GALLERY, 'hotels/siwa/agbenshal-8.jpg', 'hotels/siwa/medur-1.jpg']);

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
        $this->get(route('packages.show', $this->trip('medur')))->assertOk()->assertSee('Siwa Trip – Medur');
        $this->get(route('home'))->assertOk()->assertSee('Siwa Trip – Breezy Island');
    }

    public function test_hotel_price_follows_the_trip_date_season(): void
    {
        // Regular price, then the Christmas / New Year price where the hotel has one.
        $this->book('agbenshal', '2026-12-17')->assertOk();
        $this->book('agbenshal', '2026-12-31')->assertOk();
        $this->book('agbenshal', '2027-01-03')->assertOk();
        $this->book('adrar-taziry', '2026-12-31', ['occupancy' => 'single', 'adults_count' => 1])->assertOk();
        // No Christmas price → the regular price.
        $this->book('breezy-island', '2026-12-31', ['occupancy' => 'single', 'adults_count' => 1])->assertOk();

        $this->assertSame(
            [10000.0, 11000.0, 10000.0, 8000.0, 12500.0],
            Booking::orderBy('id')->pluck('estimated_total')->map(fn ($total) => (float) $total)->all(),
        );
        $this->assertSame('single', Booking::latest('id')->first()->occupancy);
    }

    public function test_unavailable_hotel_or_single_room_is_rejected(): void
    {
        // A season the admin marks unavailable makes the hotel unbookable on that date.
        $hotel = $this->trip('adrar-taziry')->hotels->sole();
        $seasons = $hotel->seasons;
        $seasons[1]['available'] = false;
        $hotel->update(['seasons' => $seasons]);
        $this->book('adrar-taziry', '2026-12-31')->assertUnprocessable()->assertJsonValidationErrors('package_hotel_id');

        // A hotel without a single price can't be booked as single.
        $this->trip('medur')->hotels->sole()->update(['single_price' => null]);
        $this->book('medur', '2026-12-17', ['occupancy' => 'single'])->assertUnprocessable()->assertJsonValidationErrors('occupancy');

        $this->assertSame(0, Booking::count());
    }

    public function test_per_person_room_upgrade_is_charged_per_adult(): void
    {
        $this->trip('medur')->hotels->sole()->update(['room_types' => [['name' => ['ar' => 'سويت'], 'extra_price' => 1000, 'per_person' => true]]]);

        $this->book('medur', '2026-12-17', ['room_type' => 'سويت'])->assertOk();

        // 2 × 7500 + 1000 / night × 3 nights × 2 adults.
        $this->assertEquals(21000, Booking::sole()->estimated_total);
    }
}
