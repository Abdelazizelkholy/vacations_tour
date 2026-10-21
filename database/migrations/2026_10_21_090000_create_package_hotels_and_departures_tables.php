<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('package_hotels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->json('name');
            $table->json('description')->nullable();
            $table->unsignedTinyInteger('stars')->nullable();
            $table->decimal('price', 10, 2);
            $table->json('gallery')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('package_departures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('package_id')->constrained()->cascadeOnDelete();
            $table->date('departure_date');
            $table->date('return_date')->nullable();
            $table->unsignedInteger('seats');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('package_hotel_id')->nullable()->after('package_id')->constrained()->nullOnDelete();
            $table->foreignId('package_departure_id')->nullable()->after('package_hotel_id')->constrained()->nullOnDelete();
        });

        // Carry the old single per-package hotel gallery over into a first hotel,
        // priced at the package's base price so existing totals don't change.
        DB::table('packages')->orderBy('id')->each(function ($package) {
            $gallery = json_decode($package->hotel_gallery ?? 'null', true);

            if (empty($gallery)) {
                return;
            }

            DB::table('package_hotels')->insert([
                'package_id' => $package->id,
                'name' => json_encode(['ar' => 'الفندق', 'en' => 'Hotel'], JSON_UNESCAPED_UNICODE),
                'stars' => $package->stars,
                'price' => $package->price,
                'gallery' => json_encode($gallery),
                'sort_order' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('package_departure_id');
            $table->dropConstrainedForeignId('package_hotel_id');
        });

        Schema::dropIfExists('package_departures');
        Schema::dropIfExists('package_hotels');
    }
};
