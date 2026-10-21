<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Simple key/value store for admin-editable site settings (payment details, etc).
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('payment_method')->nullable()->after('estimated_total');
            $table->string('payment_receipt')->nullable()->after('paid_at');
            $table->timestamp('receipt_uploaded_at')->nullable()->after('payment_receipt');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'payment_receipt', 'receipt_uploaded_at']);
        });

        Schema::dropIfExists('settings');
    }
};
