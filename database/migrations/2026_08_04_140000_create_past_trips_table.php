<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('past_trips', function (Blueprint $table) {
            $table->id();
            $table->json('destination');
            $table->date('trip_date');
            $table->unsignedInteger('participants_count')->nullable();
            $table->string('image');
            $table->json('gallery')->nullable();
            $table->json('story')->nullable();
            $table->json('tag')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('past_trips');
    }
};
