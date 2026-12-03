<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Tenant extends Model
{
    protected $fillable = ['name', 'slug', 'plan', 'trial_ends_at', 'subscription_status', 'opens_at', 'closes_at'];

    protected function casts(): array
    {
        return ['trial_ends_at' => 'datetime'];
    }

    public static function createForVenue(string $name): self
    {
        $base = Str::slug($name) ?: 'venue';
        $slug = $base;
        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return static::create([
            'name' => $name,
            'slug' => $slug,
            'plan' => 'starter',
            'subscription_status' => 'trialing',
            'opens_at' => \App\Support\PlatformSettings::defaultOpensAt(),
            'closes_at' => \App\Support\PlatformSettings::defaultClosesAt(),
            'trial_ends_at' => now()->addDays(\App\Support\PlatformSettings::trialDays()),
        ]);
    }

    /** Email addresses to alert about new online bookings. */
    public function ownerEmails(): array
    {
        return $this->users()->role('tenant_owner')->pluck('email')->all();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function courts(): HasMany
    {
        return $this->hasMany(Court::class)->withoutGlobalScopes();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class)->withoutGlobalScopes();
    }

    public function maxCourts(): ?int
    {
        return \App\Support\PlatformSettings::plans()[$this->plan]['max_courts'] ?? null;
    }

    public function canAddCourt(): bool
    {
        $max = $this->maxCourts();

        return $max === null || $this->courts()->count() < $max;
    }

    /** Trial running, or paid and in good standing. */
    public function isActive(): bool
    {
        return match ($this->subscription_status) {
            'active' => true,
            'trialing' => $this->trial_ends_at?->isFuture() ?? false,
            default => false,
        };
    }
}
