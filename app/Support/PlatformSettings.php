<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Platform-wide settings editable by the super admin. Values stored in the
 * `platform_settings` table override the defaults in config/plans.php and config/booking.php.
 */
class PlatformSettings
{
    public static function get(string $key, mixed $default = null): mixed
    {
        $row = DB::table('platform_settings')->where('key', $key)->value('value');

        return $row === null ? $default : json_decode($row, true);
    }

    public static function set(string $key, mixed $value): void
    {
        DB::table('platform_settings')->upsert(
            [['key' => $key, 'value' => json_encode($value), 'created_at' => now(), 'updated_at' => now()]],
            ['key'], ['value', 'updated_at']
        );
    }

    public static function trialDays(): int
    {
        return (int) static::get('trial_days', config('plans.trial_days'));
    }

    /** @return array<string, array{label:string, price_myr:int, max_courts:?int}> */
    public static function plans(): array
    {
        $overrides = static::get('plans', []);
        $plans = config('plans.plans');

        foreach ($plans as $key => $plan) {
            if (isset($overrides[$key])) {
                $plans[$key] = array_merge($plan, array_intersect_key($overrides[$key], ['price_myr' => 1, 'max_courts' => 1]));
            }
        }

        return $plans;
    }

    public static function defaultOpensAt(): int
    {
        return (int) static::get('opens_at', config('booking.opens_at'));
    }

    public static function defaultClosesAt(): int
    {
        return (int) static::get('closes_at', config('booking.closes_at'));
    }
}
