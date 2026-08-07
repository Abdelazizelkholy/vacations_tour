<?php

namespace App\Http\Controllers;

use App\Models\Package;

class BookingPageController extends Controller
{
    public function create(Package $package)
    {
        return view('bookings.create', ['package' => $package]);
    }
}
