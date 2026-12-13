<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('package_hotels', function (Blueprint $table) {
            // Per-person price when staying alone in a room (price stays the double/triple rate).
            $table->decimal('single_price', 10, 2)->nullable()->after('price');
            // [{from, to, price, single_price, available}] — overrides price/single_price for departures in that range.
            $table->json('seasons')->nullable()->after('single_price');
        });

        Schema::table('bookings', function (Blueprint $table) {
            // 'double' (double/triple room, default) or 'single'.
            $table->string('occupancy')->nullable()->after('room_type');
        });
    }

    public function down(): void
    {
        Schema::table('package_hotels', function (Blueprint $table) {
            $table->dropColumn(['single_price', 'seasons']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('occupancy');
        });
    }
};
