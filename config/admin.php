<?php

// Optional: seeds a super admin on `db:seed`. Leave both unset to skip.
// Prefer `php artisan admin:create` in production.
return [
    'email' => env('ADMIN_EMAIL'),
    'password' => env('ADMIN_PASSWORD'),
];
