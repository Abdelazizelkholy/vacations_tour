<?php


namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Package;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request)
    {
        $data = $request->validated();

        $package = Package::findOrFail($data['package_id']);

        $data['estimated_total'] = $package->estimateTotal(
            $data['adults_count'] ?? 0,
            $data['children_ages'] ?? [],
            $data['room_type'] ?? null,
        );

        $booking = Booking::create($data);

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
