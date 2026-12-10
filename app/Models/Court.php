<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Court extends Model
{
    use BelongsToTenant;

    protected $fillable = ['name', 'hourly_rate_cents', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(CourtRate::class);
    }

    /** Price in cents for the one hour starting at $hourStart. The newest matching rule wins; otherwise the normal rate. */
    public function rateForHour($hourStart): int
    {
        $rule = $this->rates->sortByDesc('id')->first(fn (CourtRate $r) => $r->covers($hourStart));

        return $rule ? $rule->rate_cents : $this->hourly_rate_cents;
    }

    /** Total price in cents for a booking from $start to $end, hour by hour. */
    public function priceFor($start, $end): int
    {
        $total = 0;
        for ($t = $start->copy(); $t < $end; $t->addHour()) {
            $total += $this->rateForHour($t);
        }

        return $total;
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }
}
