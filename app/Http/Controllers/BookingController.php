<?php


namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request)
    {
        $booking = Booking::create($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('تم استلام طلب حجزك لـ :title بنجاح! سنتواصل معك قريبًا.', [
                    'title' => t($booking->package->title),
                ]),
            ]);
        }

        return back()->with('success', __('تم إرسال طلب الحجز بنجاح!'));
    }
}
