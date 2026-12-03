<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->unsignedTinyInteger('opens_at')->default(8);
            $table->unsignedTinyInteger('closes_at')->default(23);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('customer_email')->nullable()->after('customer_phone');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', fn (Blueprint $t) => $t->dropColumn(['opens_at', 'closes_at']));
        Schema::table('bookings', fn (Blueprint $t) => $t->dropColumn('customer_email'));
    }
};
