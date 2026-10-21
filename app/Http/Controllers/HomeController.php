<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Package;
use App\Models\PastTrip;
use App\Models\Testimonial;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::query()
            ->active()
            ->normal()
            ->orderBy('name')
            ->get();

        $featuredCategory = Category::query()->active()->where('kind', Category::KIND_FEATURED)->first();
        $dayUseCategory = Category::query()->active()->where('kind', Category::KIND_DAY_USE)->first();

        $packages = Package::query()
            ->with(['category', 'hotels', 'upcomingDepartures'])
            ->latest()
            ->get();

        $memoryImages = $packages
            ->flatMap(fn (Package $package) => $package->gallery ?? [])
            ->filter(fn ($path) => Storage::disk('public')->exists($path))
            ->values();

        if ($memoryImages->isEmpty()) {
            $memoryImages = collect(['packages/sea.jpg', 'packages/sea-2.jpg']);
        }

        $testimonials = Testimonial::query()
            ->active()
            ->orderBy('sort_order')
            ->get();

        $pastTrips = PastTrip::query()
            ->active()
            ->orderBy('sort_order')
            ->get();

        return view('home.index', compact('categories', 'featuredCategory', 'dayUseCategory', 'packages', 'memoryImages', 'testimonials', 'pastTrips'));
    }
}
