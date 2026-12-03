<?php

namespace App\Models;

use App\Mail\BookingCancelled;
use App\Mail\BookingConfirmed;
use App\Mail\NewOnlineBooking;
use App\Models\Concerns\BelongsToTenant;
use App\Payments\Payments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Mail;

class Booking extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'court_id', 'user_id', 'customer_name', 'customer_phone', 'customer_email', 'source',
        'starts_at', 'ends_at', 'total_cents', 'status',
        'payment_status', 'payment_ref', 'hold_expires_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'hold_expires_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /** Confirmed bookings, plus unexpired pending ones (a player is at checkout). */
    public function scopeHoldsSlot(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->where('status', 'confirmed')
            ->orWhere(fn ($p) => $p->where('status', 'pending')->where('hold_expires_at', '>', now())));
    }

    public function isHoldExpired(): bool
    {
        return $this->hold_expires_at !== null && $this->hold_expires_at->isPast();
    }

    /** Payment succeeded: confirm the booking and tell everyone. */
    public function markPaid(): void
    {
        $this->update(['status' => 'confirmed', 'payment_status' => 'paid', 'paid_at' => now(), 'hold_expires_at' => null]);
        $this->notifyConfirmed();
    }

    /** Best-effort emails: a mail failure must never undo a confirmed booking. */
    public function notifyConfirmed(): void
    {
        try {
            if ($this->customer_email) {
                Mail::to($this->customer_email)->queue(new BookingConfirmed($this));
            }
            if ($owners = $this->tenant->ownerEmails()) {
                Mail::to($owners)->queue(new NewOnlineBooking($this));
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Cancel, refund if it was paid online, and let the player know (best-effort email). */
    public function cancel(): void
    {
        $refunded = $this->payment_status === 'paid' && Payments::gateway()?->refund($this);

        $this->update(['status' => 'cancelled'] + ($refunded ? ['payment_status' => 'refunded'] : []));

        if ($this->customer_email) {
            try {
                Mail::to($this->customer_email)->queue(new BookingCancelled($this));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /** Does a booking (or a live checkout hold) already overlap this slot on this court? */
    public static function slotTaken(int $courtId, $start, $end): bool
    {
        return static::withoutGlobalScopes()->where('court_id', $courtId)
            ->holdsSlot()
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();
    }
}
