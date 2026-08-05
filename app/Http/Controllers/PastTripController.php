<?php

namespace App\Http\Controllers;

use App\Models\PastTrip;
use App\Models\Testimonial;

class PastTripController extends Controller
{
    public function show(PastTrip $pastTrip)
    {
        $testimonials = Testimonial::query()
            ->active()
            ->orderBy('sort_order')
            ->get();

        return view('past-trips.show', ['pastTrip' => $pastTrip, 'testimonials' => $testimonials]);
    }
}
