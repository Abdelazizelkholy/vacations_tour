<?php

namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

class PaymobService
{
    /**
     * Ordered field list Paymob uses to compute the HMAC for a "TRANSACTION"
     * webhook callback. This is the widely-documented classic/Accept field
     * list; verify it against a real webhook payload from your Paymob
     * dashboard before relying on it in production, since Paymob's exact
     * field set can vary slightly per integration type.
     */
    private const HMAC_FIELDS = [
        'amount_cents',
        'created_at',
        'currency',
        'error_occured',
        'has_parent_transaction',
        'id',
        'integration_id',
        'is_3d_secure',
        'is_auth',
        'is_capture',
        'is_refunded',
        'is_standalone_payment',
        'is_voided',
        'order.id',
        'owner',
        'pending',
        'source_data.pan',
        'source_data.sub_type',
        'source_data.type',
        'success',
    ];

    /**
     * Create a Paymob payment "intention" for the given booking and return
     * the unified checkout URL the customer should be redirected to.
     */
    public function checkoutUrlFor(Booking $booking): string
    {
        $config = config('services.paymob');

        $integrationIds = array_values(array_filter([
            $config['integration_id_card'] ? (int) $config['integration_id_card'] : null,
            $config['integration_id_wallet'] ? (int) $config['integration_id_wallet'] : null,
        ]));

        if (empty($config['secret_key']) || empty($config['public_key']) || empty($integrationIds)) {
            throw new RuntimeException('Paymob is not configured. Set PAYMOB_SECRET_KEY, PAYMOB_PUBLIC_KEY and at least one integration ID in .env.');
        }

        $amountCents = (int) round(((float) $booking->estimated_total) * 100);
        [$firstName, $lastName] = $this->splitName($booking->customer_name);

        $payload = [
            'amount' => $amountCents,
            'currency' => $config['currency'],
            'payment_methods' => $integrationIds,
            'items' => [[
                'name' => 'Vacations Tours Booking #' . $booking->id,
                'amount' => $amountCents,
                'description' => t($booking->package->title ?? null) ?: 'Package booking',
                'quantity' => 1,
            ]],
            'billing_data' => [
                'apartment' => 'NA',
                'first_name' => $firstName,
                'last_name' => $lastName,
                'street' => 'NA',
                'building' => 'NA',
                'phone_number' => $booking->phone_number,
                'city' => 'NA',
                'country' => 'EG',
                'email' => $booking->email ?: 'guest@vacations-tours.app',
                'floor' => 'NA',
                'state' => 'NA',
            ],
            'special_reference' => 'booking-' . $booking->id . '-' . Str::random(6),
            'notification_url' => route('payments.webhook'),
            'redirection_url' => route('payments.return', $booking),
        ];

        // Paymob's Intention API expects "Authorization: Token <secret_key>",
        // not the "Bearer" prefix Http::withToken() uses by default.
        $response = Http::withToken($config['secret_key'], 'Token')
            ->acceptJson()
            ->post($config['base_url'] . '/v1/intention/', $payload);

        if ($response->failed()) {
            Log::error('Paymob intention creation failed', [
                'booking_id' => $booking->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            $detail = $response->json('message') ?? $response->json('detail') ?? $response->body();

            if (! is_string($detail)) {
                $detail = json_encode($detail, JSON_UNESCAPED_UNICODE);
            }

            throw new RuntimeException(sprintf(
                'Could not start the Paymob payment (HTTP %d): %s',
                $response->status(),
                Str::limit((string) $detail, 300)
            ));
        }

        $clientSecret = $response->json('client_secret');

        $booking->update(['paymob_order_id' => $response->json('intention_order_id') ?? $response->json('id')]);

        return $config['base_url'] . '/unifiedcheckout/?publicKey=' . $config['public_key'] . '&clientSecret=' . $clientSecret;
    }

    /**
     * Verify the HMAC on a TRANSACTION webhook payload against our secret.
     */
    public function verifyHmac(array $transaction, ?string $receivedHmac): bool
    {
        if (! $receivedHmac) {
            return false;
        }

        $secret = config('services.paymob.hmac_secret');

        if (empty($secret)) {
            return false;
        }

        $concatenated = collect(self::HMAC_FIELDS)
            ->map(fn (string $field) => $this->extractField($transaction, $field))
            ->implode('');

        $calculated = hash_hmac('sha512', $concatenated, $secret);

        return hash_equals($calculated, strtolower($receivedHmac));
    }

    private function extractField(array $data, string $dottedKey): string
    {
        $value = data_get($data, $dottedKey);

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) ($value ?? '');
    }

    private function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName), 2);

        return [$parts[0] ?? 'Guest', $parts[1] ?? 'Guest'];
    }
}
