<?php

namespace App\Payments;

use App\Models\Booking;

/** Fake provider for development and demos: no money moves. */
class DummyGateway implements Gateway
{
    public function checkoutUrl(Booking $booking): string
    {
        return route('pay.dummy', $booking->payment_ref);
    }

    public function refund(Booking $booking): bool
    {
        return true;
    }
}
