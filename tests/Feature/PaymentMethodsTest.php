<?php

namespace Tests\Feature;

use App\Filament\Pages\PaymentSettings;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use App\Models\Category;
use App\Models\Package;
use App\Models\Setting;
use App\Models\User;
use App\Support\PaymentOptions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentMethodsTest extends TestCase
{
    use RefreshDatabase;

    private Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.paymob' => [
            'secret_key' => 'sk', 'public_key' => 'pk', 'hmac_secret' => 'h',
            'integration_id_card' => '1', 'integration_id_wallet' => null,
            'currency' => 'EGP', 'base_url' => 'https://accept.paymob.com',
        ]]);

        Setting::setMany([
            'payment_online_enabled' => true,
            'payment_instapay_enabled' => true,
            'instapay_address' => 'vacations@instapay',
            'payment_bank_enabled' => true,
            'bank_name' => 'CIB',
            'bank_account_name' => 'Vacations Tours',
            'bank_account_number' => '100012345678',
        ]);

        $category = Category::create(['name' => ['ar' => 'سيوة'], 'slug' => 'siwa', 'kind' => Category::KIND_NORMAL, 'is_active' => true]);

        $this->package = Package::create([
            'category_id' => $category->id,
            'title' => ['ar' => 'رحلة سيوة'],
            'slug' => 'siwa-trip',
            'destination' => ['ar' => 'سيوة'],
            'description' => ['ar' => 'وصف'],
            'image_path' => 'packages/siwa-1.jpg',
            'price' => 1000,
            'price_type' => 'per_person',
            'nights' => 3,
        ]);
    }

    private function book(array $overrides = [])
    {
        return $this->postJson(route('bookings.store'), $overrides + [
            'package_id' => $this->package->id,
            'customer_name' => 'Test Customer',
            'phone_number' => '01000000000',
            'adults_count' => 2,
        ]);
    }

    public function test_booking_page_lists_the_enabled_methods(): void
    {
        $this->get(route('bookings.create', $this->package))
            ->assertOk()
            ->assertSee('value="online"', false)
            ->assertSee('value="instapay"', false)
            ->assertSee('value="bank_transfer"', false);
    }

    public function test_disabled_methods_are_not_offered(): void
    {
        Setting::setMany(['payment_online_enabled' => false, 'payment_instapay_enabled' => false]);

        $this->assertSame([PaymentOptions::BANK_TRANSFER], PaymentOptions::enabled());

        $this->book(['payment_method' => 'instapay'])->assertUnprocessable()->assertJsonValidationErrors('payment_method');
        $this->book(['payment_method' => 'online'])->assertUnprocessable()->assertJsonValidationErrors('payment_method');
    }

    public function test_online_is_hidden_when_paymob_is_not_configured(): void
    {
        config(['services.paymob.secret_key' => null]);

        $this->assertNotContains(PaymentOptions::ONLINE, PaymentOptions::enabled());
    }

    public function test_payment_method_is_required_when_methods_are_enabled(): void
    {
        $this->book()->assertUnprocessable()->assertJsonValidationErrors('payment_method');
    }

    public function test_paymob_rejection_shows_a_friendly_page_instead_of_a_500(): void
    {
        Http::fake(['accept.paymob.com/*' => Http::response(['detail' => ['Invalid Payment method integration']], 400)]);

        $this->book(['payment_method' => 'online'])->assertOk();
        $booking = Booking::sole();

        $this->get(route('payments.initiate', $booking))
            ->assertStatus(503)
            ->assertSee('#'.$booking->id)
            ->assertSee('01000000000');
    }

    public function test_online_booking_redirects_to_paymob(): void
    {
        $response = $this->book(['payment_method' => 'online'])->assertOk();

        $booking = Booking::sole();
        $this->assertSame('online', $booking->payment_method);
        $response->assertJsonPath('redirect_url', route('payments.initiate', $booking));
    }

    public function test_instapay_and_bank_bookings_are_sent_to_the_admin_as_requests(): void
    {
        foreach (['instapay', 'bank_transfer'] as $method) {
            $this->book(['payment_method' => $method])
                ->assertOk()
                ->assertJsonPath('redirect_url', null)
                ->assertJsonFragment(['booking_id' => Booking::latest('id')->first()->id]);
        }

        $this->assertSame(2, Booking::pending()->where('payment_status', 'unpaid')->count());
        $this->assertSame('2', BookingResource::getNavigationBadge());
    }

    public function test_methods_work_without_account_details(): void
    {
        Setting::setMany(['instapay_address' => null, 'bank_name' => null, 'bank_account_name' => null, 'bank_account_number' => null]);

        $this->assertContains(PaymentOptions::INSTAPAY, PaymentOptions::enabled());
        $this->assertContains(PaymentOptions::BANK_TRANSFER, PaymentOptions::enabled());

        $this->book(['payment_method' => 'bank_transfer'])->assertOk();

        // The optional customer link then just says we'll be in touch.
        $this->get(Booking::sole()->transferPageUrl())->assertOk()->assertSee('01000000000');
    }

    public function test_admin_payment_link_shows_details_and_accepts_a_receipt(): void
    {
        Storage::fake('local');

        $this->book(['payment_method' => 'instapay'])->assertOk();
        $booking = Booking::sole();

        $this->get($booking->transferPageUrl())->assertOk()->assertSee('vacations@instapay')->assertSee('2,000');

        // Unsigned links (guessing another booking's id) are rejected.
        $this->get(route('bookings.payment', $booking))->assertForbidden();

        $this->post(\URL::signedRoute('bookings.payment.receipt', $booking), [
            'receipt' => UploadedFile::fake()->create('receipt.jpg', 200, 'image/jpeg'),
        ])->assertRedirect();

        $booking->refresh();
        $this->assertSame('pending', $booking->payment_status);
        $this->assertNotNull($booking->receipt_uploaded_at);

        // A non-image/PDF file is rejected.
        $this->post(\URL::signedRoute('bookings.payment.receipt', $booking), [
            'receipt' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload'),
        ])->assertSessionHasErrors('receipt');
        Storage::disk('local')->assertExists($booking->payment_receipt);

        // Online checkout can't be started for a transfer booking.
        $this->get(route('payments.initiate', $booking))->assertStatus(422);
    }

    public function test_bank_transfer_payment_link_shows_bank_details(): void
    {
        $this->book(['payment_method' => 'bank_transfer'])->assertOk();

        $this->get(Booking::sole()->transferPageUrl())->assertOk()->assertSee('CIB')->assertSee('100012345678');
    }

    public function test_receipt_is_admin_only_and_marking_paid_sets_paid_at(): void
    {
        Storage::fake('local');

        $this->book(['payment_method' => 'bank_transfer'])->assertOk();
        $booking = Booking::sole();
        $booking->update(['payment_receipt' => UploadedFile::fake()->create('r.jpg', 200, 'image/jpeg')->store('receipts', 'local')]);

        $this->get(route('admin.bookings.receipt', $booking))->assertForbidden();

        $this->actingAs(User::factory()->create());
        $this->get(route('admin.bookings.receipt', $booking))->assertOk();

        $booking->update(['payment_status' => 'paid']);
        $this->assertNotNull($booking->fresh()->paid_at);
    }

    public function test_admin_payment_settings_page_renders_and_saves(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(PaymentSettings::getUrl())->assertOk()->assertSee('InstaPay');

        Livewire::test(PaymentSettings::class)
            ->set('data.instapay_address', 'new@instapay')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('new@instapay', PaymentOptions::setting('instapay_address'));
    }
}
