<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->json('child_pricing_tiers')->nullable()->after('price_type');
            $table->json('child_policy_note')->nullable()->after('child_pricing_tiers');
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            $table->dropColumn(['child_pricing_tiers', 'child_policy_note']);
        });
    }
};
