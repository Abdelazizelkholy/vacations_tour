<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            // Relates to the Package model
            $table->foreignId('package_id')
                ->constrained('packages')
                ->cascadeOnDelete();

            $table->string('customer_name');
            $table->string('phone_number');

            // Status lifecycle management
            $table->enum('status', ['pending', 'contacted', 'confirmed', 'cancelled'])
                ->default('pending');

            $table->text('admin_notes')->nullable();
            $table->timestamps();

            // Indexes for fast querying in admin panel
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
