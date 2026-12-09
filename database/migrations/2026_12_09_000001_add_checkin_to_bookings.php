<?php

use App\Models\Booking;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('checkin_code', 6)->nullable()->unique();
            $table->timestamp('checked_in_at')->nullable();
        });

        // Existing bookings need a code too.
        DB::table('bookings')->orderBy('id')->pluck('id')->each(
            fn ($id) => DB::table('bookings')->where('id', $id)->update(['checkin_code' => Booking::newCheckinCode()])
        );
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['checkin_code']);
            $table->dropColumn(['checkin_code', 'checked_in_at']);
        });
    }
};
