<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            // unpaid (pay at venue) | pending (at checkout) | paid | failed | expired | refunded
            $table->string('payment_status')->default('unpaid');
            $table->string('payment_ref')->nullable()->unique();
            $table->dateTime('hold_expires_at')->nullable();
            $table->dateTime('paid_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['payment_ref']);
            $table->dropColumn(['payment_status', 'payment_ref', 'hold_expires_at', 'paid_at']);
        });
    }
};
