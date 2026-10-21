<?php

namespace Tests\Feature;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Packages\PackageResource;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Package;
use App\Models\PackageDeparture;
use App\Models\PackageHotel;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageDepartureBookingTest extends TestCase
{
    use RefreshDatabase;

    private Package $package;

    private PackageHotel $hotel;

    private PackageDeparture $departure;

    protected function setUp(): void
    {
        parent::setUp();

        // These tests cover seats/pricing; payment method choice is covered in PaymentMethodsTest.
        Setting::setMany(['payment_online_enabled' => false, 'payment_instapay_enabled' => false, 'payment_bank_enabled' => false]);

        $category = Category::create(['name' => ['ar' => 'سيوة'], 'slug' => 'siwa', 'kind' => Category::KIND_NORMAL, 'is_active' => true]);

        $this->package = Package::create([
            'category_id' => $category->id,
            'title' => ['ar' => 'رحلة سيوة', 'en' => 'Siwa Trip'],
            'slug' => 'siwa-trip',
            'destination' => ['ar' => 'سيوة'],
            'description' => ['ar' => 'وصف'],
            'image_path' => 'packages/siwa-1.jpg',
            'price' => 1000,
            'price_type' => 'per_person',
            'nights' => 3,
        ]);

        $this->hotel = $this->package->hotels()->create(['name' => ['ar' => 'فندق'], 'price' => 2500]);

        $this->departure = $this->package->departures()->create([
            'departure_date' => today()->addWeek(),
            'seats' => 5,
        ]);
    }

    private function book(array $overrides = [])
    {
        return $this->postJson(route('bookings.store'), $overrides + [
            'package_id' => $this->package->id,
            'package_hotel_id' => $this->hotel->id,
            'package_departure_id' => $this->departure->id,
            'customer_name' => 'Test Customer',
            'phone_number' => '01000000000',
            'adults_count' => 2,
            'children_count' => 1,
            'children_ages' => [10],
        ]);
    }

    public function test_booking_uses_seats_and_hotel_price(): void
    {
        $this->book()->assertOk();

        $booking = Booking::sole();
        $this->assertSame($this->hotel->id, $booking->package_hotel_id);
        $this->assertSame($this->departure->departure_date->toDateString(), $booking->trip_date->toDateString());
        $this->assertEquals(7500, $booking->estimated_total); // 3 travellers × 2500, no child tiers
        $this->assertSame(2, $this->departure->fresh()->remainingSeats());
    }

    public function test_cannot_book_more_travellers_than_remaining_seats(): void
    {
        $this->book()->assertOk();

        $this->book()->assertUnprocessable()->assertJsonValidationErrors('package_departure_id');

        $this->assertSame(1, Booking::count());
    }

    public function test_departure_becomes_sold_out_and_cancelling_frees_seats(): void
    {
        $this->book(['adults_count' => 5, 'children_count' => 0, 'children_ages' => []])->assertOk();

        $this->assertTrue($this->departure->fresh()->isSoldOut());
        $this->assertTrue($this->package->fresh()->isSoldOut());

        $this->book(['adults_count' => 1, 'children_count' => 0, 'children_ages' => []])->assertUnprocessable();

        Booking::sole()->update(['status' => 'cancelled']);

        $this->assertSame(5, $this->departure->fresh()->remainingSeats());
        $this->assertFalse($this->package->fresh()->isSoldOut());
    }

    public function test_hotel_and_date_are_required_when_the_package_has_them(): void
    {
        $this->book(['package_hotel_id' => null])->assertUnprocessable()->assertJsonValidationErrors('package_hotel_id');
        $this->book(['package_departure_id' => null])->assertUnprocessable()->assertJsonValidationErrors('package_departure_id');
    }

    public function test_cannot_book_a_hotel_or_date_from_another_package(): void
    {
        $other = $this->package->replicate()->fill(['slug' => 'other']);
        $other->save();
        $otherDeparture = $other->departures()->create(['departure_date' => today()->addWeek(), 'seats' => 10]);

        $this->book(['package_departure_id' => $otherDeparture->id])->assertUnprocessable()->assertJsonValidationErrors('package_departure_id');
    }

    public function test_pages_render_with_hotels_and_sold_out_dates(): void
    {
        $this->book(['adults_count' => 5, 'children_count' => 0, 'children_ages' => []])->assertOk();

        $this->get(route('packages.show', $this->package))->assertOk()->assertSee('Sold Out')->assertSee('2,500');
        $this->get(route('bookings.create', $this->package))->assertOk()->assertSee('Sold Out');
        $this->get(route('home'))->assertOk();
    }

    public function test_extras_show_on_package_and_booking_pages(): void
    {
        $this->package->extras()->create(['title' => ['ar' => 'سفاري الصحراء'], 'price' => 450, 'charge_type' => 'per_person']);

        $this->get(route('packages.show', $this->package))->assertOk()->assertSee('سفاري الصحراء')->assertSee('450');
        $this->get(route('bookings.create', $this->package))->assertOk()->assertSee('name="extra_ids"', false);
    }

    public function test_price_follows_the_chosen_hotel_including_children_and_per_night(): void
    {
        $this->package->update([
            'price_type' => 'per_night',
            'child_pricing_tiers' => [['max_age' => 11.99, 'charge_type' => 'percentage', 'charge_value' => 50]],
        ]);
        $cheap = $this->package->hotels()->create(['name' => ['ar' => 'فندق اقتصادي'], 'price' => 400, 'sort_order' => 1]);

        // Package price (1000) must be ignored: 400/night × 3 nights = 1200 per adult; child aged 10 = 50% = 600.
        $this->book(['package_hotel_id' => $cheap->id])->assertOk();
        $this->assertEquals(2 * 1200 + 600, Booking::latest('id')->first()->estimated_total);

        // Same booking at the other hotel: 2500 × 3 = 7500 per adult; child = 3750.
        $this->book(['package_hotel_id' => $this->hotel->id, 'package_departure_id' => $this->package->departures()->create(['departure_date' => today()->addWeeks(2), 'seats' => 10])->id])->assertOk();
        $this->assertEquals(2 * 7500 + 3750, Booking::latest('id')->first()->estimated_total);
    }

    public function test_room_upgrades_come_from_the_chosen_hotel(): void
    {
        $this->hotel->update(['room_types' => [['name' => ['ar' => 'جناح'], 'extra_price' => 500]]]);
        $other = $this->package->hotels()->create([
            'name' => ['ar' => 'فندق تاني'],
            'price' => 2500,
            'room_types' => [['name' => ['ar' => 'جناح'], 'extra_price' => 100], ['name' => ['ar' => 'فيلا'], 'extra_price' => 2000]],
            'sort_order' => 1,
        ]);
        $this->departure->update(['seats' => 50]);

        // Same room name, different hotels → each hotel's own upgrade price (× 3 nights, once per booking).
        $this->book(['room_type' => 'جناح'])->assertOk();
        $this->assertEquals(7500 + 500 * 3, Booking::latest('id')->first()->estimated_total);

        $this->book(['package_hotel_id' => $other->id, 'room_type' => 'جناح'])->assertOk();
        $this->assertEquals(7500 + 100 * 3, Booking::latest('id')->first()->estimated_total);

        // A room that only the other hotel has is rejected.
        $this->book(['room_type' => 'فيلا'])->assertUnprocessable()->assertJsonValidationErrors('room_type');
    }

    public function test_extras_are_added_to_the_total_and_snapshotted(): void
    {
        $transfer = $this->package->extras()->create(['title' => ['ar' => 'توصيل المطار'], 'price' => 300, 'charge_type' => 'per_booking']);
        $safari = $this->package->extras()->create(['title' => ['ar' => 'سفاري'], 'price' => 200, 'charge_type' => 'per_person']);

        $this->book(['extra_ids' => [$transfer->id, $safari->id]])->assertOk();

        $booking = Booking::sole();
        // 3 travellers × 2500 (hotel) + 300 once + 200 × 3 travellers
        $this->assertEquals(7500 + 300 + 600, $booking->estimated_total);
        $this->assertEquals([300, 600], array_column($booking->extras, 'total'));

        // Editing the extra later doesn't change what the old booking recorded.
        $safari->update(['price' => 999]);
        $this->assertSame(600, (int) $booking->fresh()->extras[1]['total']);
    }

    public function test_cannot_add_an_extra_from_another_package(): void
    {
        $other = $this->package->replicate()->fill(['slug' => 'other']);
        $other->save();
        $foreignExtra = $other->extras()->create(['title' => ['ar' => 'x'], 'price' => 1]);

        $this->book(['extra_ids' => [$foreignExtra->id]])->assertUnprocessable()->assertJsonValidationErrors('extra_ids.0');
    }

    public function test_admin_package_and_booking_pages_render(): void
    {
        $this->book()->assertOk();

        $this->actingAs(User::factory()->create());

        $this->get(PackageResource::getUrl('edit', ['record' => $this->package]))->assertOk()->assertSee('3 booked / 2 left');
        $this->get(PackageResource::getUrl('create'))->assertOk();
        $this->get(BookingResource::getUrl('index'))->assertOk();
        $this->get(BookingResource::getUrl('edit', ['record' => Booking::sole()]))->assertOk();
    }
}
