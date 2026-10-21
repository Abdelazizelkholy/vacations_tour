<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Package;
use App\Models\PackageDeparture;
use App\Support\PaymentOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function store(StoreBookingRequest $request)
    {
        $data = $request->validated();

        $package = Package::with(['hotels', 'extras'])->findOrFail($data['package_id']);

        if ($package->hotels->isNotEmpty() && empty($data['package_hotel_id'])) {
            throw ValidationException::withMessages(['package_hotel_id' => __('برجاء اختيار فندق من فنادق الرحلة.')]);
        }

        if (empty($data['package_departure_id']) && $package->departures()->upcoming()->exists()) {
            throw ValidationException::withMessages(['package_departure_id' => __('برجاء اختيار موعد من مواعيد الرحلة.')]);
        }

        $hotel = $package->hotels->firstWhere('id', $data['package_hotel_id'] ?? null);
        if (! empty($data['room_type'])
            && ! collect($package->roomTypesFor($hotel))->contains(fn ($room) => t($room['name'] ?? null) === $data['room_type'])) {
            throw ValidationException::withMessages(['room_type' => __('نوع الغرفة ده مش متاح في الفندق اللي اخترته.')]);
        }

        $extras = $package->extras->whereIn('id', $data['extra_ids'] ?? [])->values();
        $travellers = Booking::travellersCount($data['adults_count'] ?? null, $data['children_count'] ?? null);

        $data['estimated_total'] = $package->estimateTotal(
            $data['adults_count'] ?? 0,
            $data['children_ages'] ?? [],
            $data['room_type'] ?? null,
            $hotel,
            $extras,
            $travellers,
        );

        $data['extras'] = $extras->isEmpty() ? null : $extras->map(fn ($extra) => [
            'id' => $extra->id,
            'title' => $extra->title,
            'price' => (float) $extra->price,
            'charge_type' => $extra->charge_type,
            'total' => $extra->costFor($travellers),
        ])->all();
        unset($data['extra_ids']);

        $booking = DB::transaction(function () use ($data) {
            if (! empty($data['package_departure_id'])) {
                // Lock the departure row so two concurrent bookings can't both take the last seats.
                $departure = PackageDeparture::whereKey($data['package_departure_id'])->lockForUpdate()->firstOrFail();

                if ($departure->departure_date->isBefore(today())) {
                    throw ValidationException::withMessages(['package_departure_id' => __('هذا الموعد انتهى، برجاء اختيار موعد آخر.')]);
                }

                $remaining = $departure->remainingSeats();
                $requested = Booking::travellersCount($data['adults_count'] ?? null, $data['children_count'] ?? null);

                if ($remaining === 0) {
                    throw ValidationException::withMessages(['package_departure_id' => __('عذرًا، هذا الموعد كامل العدد.')]);
                }

                if ($requested > $remaining) {
                    throw ValidationException::withMessages(['package_departure_id' => __('عذرًا، المتبقي في هذا الموعد :count أماكن فقط.', ['count' => $remaining])]);
                }

                $data['trip_date'] = $departure->departure_date;
            }

            return Booking::create($data);
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('تم استلام طلب حجزك لـ :title بنجاح! سنتواصل معك قريبًا.', [
                    'title' => t($booking->package->title),
                ]),
                'booking_id' => $booking->id,
                'estimated_total' => $booking->estimated_total,
                // Where to send the customer next: Paymob checkout, or the InstaPay / bank details page.
                'redirect_url' => match (true) {
                    $booking->estimated_total <= 0 => null,
                    $booking->payment_method === PaymentOptions::ONLINE => route('payments.initiate', $booking),
                    PaymentOptions::isManual($booking->payment_method) => $booking->transferPageUrl(),
                    default => null,
                },
            ]);
        }

        return back()->with('success', __('تم إرسال طلب الحجز بنجاح!'));
    }
}
