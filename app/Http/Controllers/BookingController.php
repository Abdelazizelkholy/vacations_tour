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
                'message' => 'Your booking inquiry for ' . $booking->package->title . ' has been received! We will contact you shortly.',
            ]);
        }

        return back()->with('success', 'Booking submitted successfully!');
    }
}
