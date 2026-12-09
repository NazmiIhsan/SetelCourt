<?php

return [
    // Public booking: bookable hours (24h clock), whole-hour slots only.
    'opens_at' => 8,
    'closes_at' => 23,
    'max_hours' => 3,
    'max_days_ahead' => 30,

    // Warn the front desk this many minutes before a checked-in booking ends.
    'ending_soon_minutes' => (int) env('BOOKING_ENDING_SOON_MINUTES', 10),
];
