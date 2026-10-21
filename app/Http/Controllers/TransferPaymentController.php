<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Support\PaymentOptions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * InstaPay / bank transfer flow: show the account details for a booking and
 * let the customer upload their transfer receipt for the admin to verify.
 * Both routes are signed (see Booking::transferPageUrl()).
 */
class TransferPaymentController extends Controller
{
    public function show(Booking $booking)
    {
        abort_unless(PaymentOptions::isManual($booking->payment_method), 404);

        $booking->load(['package', 'hotel', 'departure']);

        return view('payments.transfer', [
            'booking' => $booking,
            'details' => PaymentOptions::details($booking->payment_method),
            'instapayLink' => $booking->payment_method === PaymentOptions::INSTAPAY ? PaymentOptions::instapayLink() : null,
            'note' => PaymentOptions::transferNote(),
        ]);
    }

    public function uploadReceipt(Request $request, Booking $booking)
    {
        abort_unless(PaymentOptions::isManual($booking->payment_method), 404);
        abort_if($booking->payment_status === 'paid', 422, __('الحجز ده مدفوع بالفعل.'));

        $request->validate([
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'receipt.required' => __('برجاء اختيار صورة أو ملف إيصال التحويل.'),
            'receipt.mimes' => __('الإيصال لازم يكون صورة (JPG / PNG / WEBP) أو PDF.'),
            'receipt.max' => __('حجم الإيصال لازم يكون أقل من 5 ميجا.'),
        ]);

        // Receipts hold bank details, so they go on the private disk (not public/storage);
        // admins view them through the auth-checked admin.bookings.receipt route.
        $path = $request->file('receipt')->store('receipts', 'local');

        if ($booking->payment_receipt) {
            Storage::disk('local')->delete($booking->payment_receipt);
        }

        $booking->update([
            'payment_receipt' => $path,
            'receipt_uploaded_at' => now(),
            'payment_status' => 'pending',
        ]);

        return redirect($booking->transferPageUrl())
            ->with('receipt_uploaded', true);
    }

    /**
     * Admin-only: stream a booking's receipt from the private disk.
     */
    public function receipt(Request $request, Booking $booking)
    {
        $user = $request->user();

        abort_unless($user && $user->canAccessPanel(filament()->getPanel('admin')), 403);
        abort_unless($booking->payment_receipt && Storage::disk('local')->exists($booking->payment_receipt), 404);

        return Storage::disk('local')->response($booking->payment_receipt);
    }
}
