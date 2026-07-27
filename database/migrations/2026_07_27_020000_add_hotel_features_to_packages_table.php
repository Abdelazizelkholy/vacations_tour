<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->unsignedTinyInteger('stars')->nullable()->after('destination');
            $table->boolean('has_aqua_park')->default(false)->after('stars');
            $table->boolean('is_all_inclusive')->default(false)->after('has_aqua_park');
            $table->boolean('is_beachfront')->default(false)->after('is_all_inclusive');
            $table->boolean('is_kids_friendly')->default(false)->after('is_beachfront');
            $table->boolean('is_day_use')->default(false)->after('is_kids_friendly');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn([
                'stars',
                'has_aqua_park',
                'is_all_inclusive',
                'is_beachfront',
                'is_kids_friendly',
                'is_day_use',
            ]);
        });
    }
};
