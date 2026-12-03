<?php

return [
    // 'dummy' = fake checkout, no real money (TEST ONLY). 'none' = players pay at the venue.
    // A real provider (Billplz, Stripe...) would implement App\Payments\Gateway and be added in App\Payments\Payments.
    'driver' => env('PAYMENT_DRIVER', 'dummy'),

    // How long an unpaid slot is held while the player is at checkout.
    'hold_minutes' => 10,
];
