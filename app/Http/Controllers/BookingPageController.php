<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Request;

class BookingPageController extends Controller
{
    public function create(Request $request, Package $package)
    {
        $package->load(['hotels', 'extras', 'upcomingDepartures']);

        return view('bookings.create', [
            'package' => $package,
            'selectedHotelId' => $request->integer('hotel') ?: $package->hotels->first()?->id,
            'selectedDepartureId' => $request->integer('departure')
                ?: $package->upcomingDepartures->first(fn ($departure) => ! $departure->isSoldOut())?->id,
        ]);
    }
}
