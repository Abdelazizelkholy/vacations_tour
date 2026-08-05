<?php

use App\Models\PastTrip;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('past_trips', function (Blueprint $table) {
            $table->string('slug')->nullable()->unique()->after('id');
        });

        PastTrip::whereNull('slug')->get()->each(function (PastTrip $trip) {
            $base = Str::slug(($trip->destination['en'] ?? $trip->destination['ar'] ?? 'trip') . '-' . $trip->trip_date->format('Y-m'));
            $slug = $base;
            $suffix = 1;

            while (PastTrip::where('slug', $slug)->where('id', '!=', $trip->id)->exists()) {
                $slug = $base . '-' . (++$suffix);
            }

            $trip->update(['slug' => $slug]);
        });
    }

    public function down(): void
    {
        Schema::table('past_trips', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
