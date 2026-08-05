<?php

namespace App\Http\Controllers;

use App\Models\PastTrip;

class PastTripController extends Controller
{
    public function show(PastTrip $pastTrip)
    {
        return view('past-trips.show', ['pastTrip' => $pastTrip]);
    }
}
