<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['name', 'description']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->json('name')->after('id');
            $table->json('description')->nullable()->after('name');
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['title', 'destination', 'description', 'duration_text']);
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->json('title')->after('category_id');
            $table->json('destination')->after('title');
            $table->json('description')->after('slug');
            $table->json('duration_text')->nullable()->after('price_type');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn(['name', 'description']);
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->string('name')->after('id');
            $table->text('description')->nullable()->after('name');
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['title', 'destination', 'description', 'duration_text']);
        });

        Schema::table('packages', function (Blueprint $table) {
            $table->string('title')->after('category_id');
            $table->string('destination')->after('title');
            $table->text('description')->after('slug');
            $table->string('duration_text')->nullable()->after('price_type');
        });
    }
};
