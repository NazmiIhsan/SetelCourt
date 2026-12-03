<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Illuminate\Console\Command;

class ExpirePendingBookings extends Command
{
    protected $signature = 'bookings:expire-pending';

    protected $description = 'Release slots held for checkouts that were never paid';

    public function handle(): int
    {
        $n = Booking::withoutGlobalScopes()->where('status', 'pending')->where('hold_expires_at', '<', now())
            ->update(['status' => 'cancelled', 'payment_status' => 'expired']);

        $this->info("Expired {$n} unpaid booking(s).");

        return self::SUCCESS;
    }
}
