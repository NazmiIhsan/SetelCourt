<?php

// SaaS plans. max_courts null = unlimited. Prices are display-only until billing is wired up.
return [
    'trial_days' => 14,
    'plans' => [
        'starter' => ['label' => 'Starter', 'price_myr' => 49, 'max_courts' => 3],
        'pro' => ['label' => 'Pro', 'price_myr' => 149, 'max_courts' => 10],
        'unlimited' => ['label' => 'Unlimited', 'price_myr' => 349, 'max_courts' => null],
    ],
];
