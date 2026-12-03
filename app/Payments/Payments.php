<?php

namespace App\Payments;

/** Resolves the configured gateway. null means online payment is off (pay at venue). */
class Payments
{
    public static function gateway(): ?Gateway
    {
        return match (config('payments.driver')) {
            'dummy' => new DummyGateway(),
            default => null,
        };
    }

    public static function enabled(): bool
    {
        return static::gateway() !== null;
    }

    public static function isDummy(): bool
    {
        return static::gateway() instanceof DummyGateway;
    }
}
