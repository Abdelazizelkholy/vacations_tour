<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->json('gallery')->nullable()->after('image_path');
            $table->json('schedules')->nullable()->after('duration_text');
            $table->text('accommodation_details')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['gallery', 'schedules', 'accommodation_details']);
        });
    }
};
