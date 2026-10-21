<?php

namespace App\Http\Controllers;

use App\Models\Package;

class PackageController extends Controller
{
    public function show(Package $package)
    {
        $package->load(['category', 'hotels', 'extras', 'upcomingDepartures']);

        return view('packages.show', compact('package'));
    }
}
