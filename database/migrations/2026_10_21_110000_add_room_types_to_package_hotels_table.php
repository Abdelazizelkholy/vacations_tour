<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('package_hotels', function (Blueprint $table) {
            $table->json('room_types')->nullable()->after('price');
        });

        // Room upgrades now live on each hotel: give every existing hotel a copy
        // of its package's room types so current upgrade options keep working.
        DB::table('packages')->whereNotNull('room_types')->orderBy('id')->each(function ($package) {
            DB::table('package_hotels')
                ->where('package_id', $package->id)
                ->whereNull('room_types')
                ->update(['room_types' => $package->room_types]);
        });
    }

    public function down(): void
    {
        Schema::table('package_hotels', function (Blueprint $table) {
            $table->dropColumn('room_types');
        });
    }
};
