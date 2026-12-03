<?php

namespace App\Payments;

use App\Models\Booking;

/** A payment provider. Implement this to plug in Billplz, Stripe, etc. */
interface Gateway
{
    /** Where to send the player to pay for this pending booking. */
    public function checkoutUrl(Booking $booking): string;

    /** Refund a paid booking. Return true if the money is on its way back. */
    public function refund(Booking $booking): bool;
}
