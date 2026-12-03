<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    use BelongsToTenant;

    protected $fillable = ['court_id', 'user_id', 'customer_name', 'customer_phone', 'customer_email', 'source', 'starts_at', 'ends_at', 'total_cents', 'status'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /** Cancel and let the player know (best-effort email). */
    public function cancel(): void
    {
        $this->update(['status' => 'cancelled']);

        if ($this->customer_email) {
            try {
                \Illuminate\Support\Facades\Mail::to($this->customer_email)->queue(new \App\Mail\BookingCancelled($this));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /** Does a confirmed booking already overlap this slot on this court? */
    public static function slotTaken(int $courtId, $start, $end): bool
    {
        return static::withoutGlobalScopes()->where('court_id', $courtId)
            ->where('status', 'confirmed')
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();
    }
}
