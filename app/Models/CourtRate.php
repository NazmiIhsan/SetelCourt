<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A price override: "on these days, between these hours, this court costs this much per hour". */
class CourtRate extends Model
{
    use BelongsToTenant;

    public const DAY_NAMES = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    protected $fillable = ['court_id', 'label', 'days', 'start_hour', 'end_hour', 'rate_cents'];

    protected function casts(): array
    {
        return ['days' => 'array'];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /** Does this rule cover the hour that starts at $hourStart? */
    public function covers($hourStart): bool
    {
        return in_array($hourStart->dayOfWeekIso, array_map('intval', $this->days), true)
            && $hourStart->hour >= $this->start_hour
            && $hourStart->hour < $this->end_hour;
    }

    public function daysLabel(): string
    {
        $d = collect($this->days)->map(fn ($x) => (int) $x)->sort()->values()->all();

        return match (true) {
            $d === [1, 2, 3, 4, 5, 6, 7] => 'Every day',
            $d === [1, 2, 3, 4, 5] => 'Mon-Fri',
            $d === [6, 7] => 'Sat-Sun',
            default => collect($d)->map(fn ($x) => self::DAY_NAMES[$x])->implode(', '),
        };
    }

    public function hoursLabel(): string
    {
        $f = fn (int $h) => now()->setTime($h % 24, 0)->format('g A');

        return $this->start_hour === 0 && $this->end_hour === 24 ? 'all day' : $f($this->start_hour) . ' - ' . $f($this->end_hour);
    }
}
