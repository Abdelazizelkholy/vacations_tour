<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\PaymobService;
use App\Support\PaymentOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PaymentController extends Controller
{
    public function initiate(Booking $booking, PaymobService $paymob)
    {
        abort_if(! $booking->estimated_total || (float) $booking->estimated_total <= 0, 422, 'This booking has no payable amount.');
        abort_if($booking->payment_status === 'paid', 422, 'This booking is already paid.');
        abort_if(PaymentOptions::isManual($booking->payment_method), 422, 'This booking is paid by transfer, not online.');

        try {
            $checkoutUrl = $paymob->checkoutUrlFor($booking);
        } catch (RuntimeException $e) {
            // Paymob rejected the request (bad keys / integration ID, outage...). The booking itself
            // is already saved, so show the customer a friendly page instead of a 500.
            report($e);

            return response()->view('payments.return', ['booking' => $booking, 'checkoutUnavailable' => true], 503);
        }

        return redirect()->away($checkoutUrl);
    }

    public function webhook(Request $request, PaymobService $paymob)
    {
        $payload = $request->all();

        Log::info('Paymob webhook received', ['type' => $payload['type'] ?? null]);

        if (($payload['type'] ?? null) !== 'TRANSACTION') {
            return response()->json(['status' => 'ignored']);
        }

        $transaction = $payload['obj'] ?? [];
        $receivedHmac = $request->query('hmac');

        if (! $paymob->verifyHmac($transaction, $receivedHmac)) {
            Log::warning('Paymob webhook HMAC verification failed', ['special_reference' => $transaction['order']['id'] ?? null]);

            abort(403, 'Invalid HMAC.');
        }

        $specialReference = $transaction['order']['merchant_order_id']
            ?? $transaction['order']['id']
            ?? null;

        $bookingId = $this->extractBookingId($specialReference);

        $booking = $bookingId ? Booking::find($bookingId) : null;

        if (! $booking) {
            Log::warning('Paymob webhook: booking not found', ['reference' => $specialReference]);

            return response()->json(['status' => 'booking_not_found']);
        }

        if (! empty($transaction['success'])) {
            $booking->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);
        } else {
            $booking->update(['payment_status' => 'failed']);
        }

        return response()->json(['status' => 'ok']);
    }

    public function return(Booking $booking)
    {
        return view('payments.return', ['booking' => $booking]);
    }

    private function extractBookingId(?string $specialReference): ?int
    {
        if (! $specialReference || ! preg_match('/^booking-(\d+)/', $specialReference, $matches)) {
            return null;
        }

        return (int) $matches[1];
    }
}
