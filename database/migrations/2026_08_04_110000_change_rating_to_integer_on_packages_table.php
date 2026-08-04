<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('rating');
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->unsignedTinyInteger('rating')->nullable()->after('stars');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn('rating');
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->decimal('rating', 2, 1)->nullable()->after('stars');
        });
    }
};
