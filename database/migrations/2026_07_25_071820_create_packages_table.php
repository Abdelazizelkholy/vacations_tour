<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('destination');
            $table->text('description');
            $table->string('image_path');

            // Flexible Pricing Schema
            $table->decimal('price', 10, 2);
            $table->enum('price_type', ['per_night', 'per_person'])->default('per_person');
            $table->string('duration_text')->nullable(); // e.g. "4 Days / 3 Nights"
            $table->text('inclusions')->nullable(); // e.g. "Includes flights & transfers"

            $table->boolean('is_featured')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};
