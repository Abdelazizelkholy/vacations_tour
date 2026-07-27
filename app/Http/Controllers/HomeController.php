<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Package;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::query()
            ->active()
            ->orderBy('name')
            ->get();

        $packages = Package::query()
            ->with('category')
            ->latest()
            ->get();

        $memoryImages = $packages
            ->flatMap(fn (Package $package) => $package->gallery ?? [])
            ->filter(fn ($path) => Storage::disk('public')->exists($path))
            ->values();

        if ($memoryImages->isEmpty()) {
            $memoryImages = collect(['packages/sea.jpg', 'packages/sea-2.jpg']);
        }

        return view('home.index', compact('categories', 'packages', 'memoryImages'));
    }
}
