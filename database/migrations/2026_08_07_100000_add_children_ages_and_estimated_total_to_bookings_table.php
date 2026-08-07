<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->json('children_ages')->nullable()->after('children_count');
            $table->decimal('estimated_total', 10, 2)->nullable()->after('children_ages');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['children_ages', 'estimated_total']);
        });
    }
};
