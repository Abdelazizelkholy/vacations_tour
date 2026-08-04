<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->json('itinerary')->nullable()->after('description');
            $table->json('accommodations')->nullable()->after('itinerary');
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('accommodation_details');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->text('accommodation_details')->nullable()->after('description');
            $table->dropColumn(['itinerary', 'accommodations']);
        });
    }
};
