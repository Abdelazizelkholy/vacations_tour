<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->json('room_types')->nullable()->after('schedules');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('room_type')->nullable()->after('phone_number');
            $table->unsignedTinyInteger('rooms_count')->nullable()->after('room_type');
            $table->unsignedTinyInteger('adults_count')->nullable()->after('rooms_count');
            $table->unsignedTinyInteger('children_count')->nullable()->after('adults_count');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('room_types');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['room_type', 'rooms_count', 'adults_count', 'children_count']);
        });
    }
};
