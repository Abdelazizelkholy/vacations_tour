<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Package;
use App\Models\PackageDeparture;
use App\Models\PackageHotel;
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

        // Hotel prices/availability depend on the trip date (seasons).
        $tripDate = ! empty($data['package_departure_id'])
            ? $package->departures()->find($data['package_departure_id'])?->departure_date
            : null;

        if ($hotel && ! $hotel->isAvailableOn($tripDate)) {
            throw ValidationException::withMessages(['package_hotel_id' => __('الفندق ده مش متاح في الموعد اللي اخترته، برجاء اختيار فندق أو موعد تاني.')]);
        }

        $single = ($data['occupancy'] ?? null) === PackageHotel::OCCUPANCY_SINGLE;
        if ($single && (! $hotel || $hotel->singlePriceFor($tripDate) === null)) {
            throw ValidationException::withMessages(['occupancy' => __('الغرفة الفردية مش متاحة في الفندق ده في الموعد اللي اخترته.')]);
        }
        if ($hotel) {
            $data['occupancy'] = $single ? PackageHotel::OCCUPANCY_SINGLE : PackageHotel::OCCUPANCY_DOUBLE;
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
            $tripDate,
            $single,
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
                'message' => PaymentOptions::isManual($booking->payment_method)
                    ? __('تم إرسال طلب حجزك رقم #:id لـ :title للإدارة بنجاح! هنتواصل معاك على :phone ونبعتلك بيانات الدفع عن طريق :method.', [
                        'id' => $booking->id,
                        'title' => t($booking->package->title),
                        'phone' => $booking->phone_number,
                        'method' => PaymentOptions::label($booking->payment_method),
                    ])
                    : __('تم استلام طلب حجزك لـ :title بنجاح! سنتواصل معك قريبًا.', [
                        'title' => t($booking->package->title),
                    ]),
                'booking_id' => $booking->id,
                'estimated_total' => $booking->estimated_total,
                // Only online payment moves on to a checkout; InstaPay / bank bookings are requests the admin follows up on.
                'redirect_url' => $booking->payment_method === PaymentOptions::ONLINE && $booking->estimated_total > 0
                    ? route('payments.initiate', $booking)
                    : null,
            ]);
        }

        return back()->with('success', __('تم إرسال طلب الحجز بنجاح!'));
    }
}
