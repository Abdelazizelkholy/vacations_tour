<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('email')->nullable()->after('phone_number');
            $table->string('payment_status')->default('unpaid')->after('estimated_total');
            $table->string('paymob_order_id')->nullable()->after('payment_status');
            $table->timestamp('paid_at')->nullable()->after('paymob_order_id');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['email', 'payment_status', 'paymob_order_id', 'paid_at']);
        });
    }
};
