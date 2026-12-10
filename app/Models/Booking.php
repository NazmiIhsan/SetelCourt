<?php

namespace App\Models;

use App\Exceptions\SlotTakenException;
use App\Mail\BookingCancelled;
use App\Mail\BookingConfirmed;
use App\Mail\NewOnlineBooking;
use App\Models\Concerns\BelongsToTenant;
use App\Payments\Payments;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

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
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'hold_expires_at' => 'datetime', 'paid_at' => 'datetime', 'checked_in_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $booking) => $booking->checkin_code ??= static::newCheckinCode());
    }

    /** Short enough to type at the counter; no 0/O or 1/I to mix up. */
    public static function newCheckinCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = collect(range(1, 6))->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])->implode('');
        } while (static::withoutGlobalScopes()->where('checkin_code', $code)->exists());

        return $code;
    }

    /** What the player's QR code opens: the staff check-in screen (login required). */
    public function checkinUrl(): string
    {
        return route('checkin.show', $this->checkin_code);
    }

    /** The player's own page. Signed so nobody can open someone else's by changing the number. */
    public function ticketUrl(): string
    {
        return url(URL::signedRoute('ticket.show', ['booking' => $this->id], absolute: false));
    }

    /** What the ticket page shows: waiting (QR code), playing (timer), over or cancelled. */
    public function ticketState(): string
    {
        return match (true) {
            $this->status === 'cancelled' => 'cancelled',
            $this->ends_at->isPast() => 'over',
            $this->checked_in_at !== null => 'playing',
            default => 'waiting',
        };
    }

    /** Why this player can't be checked in right now, or null if they can. */
    public function checkInProblem(): ?string
    {
        return match (true) {
            $this->status === 'cancelled' => 'This booking was cancelled.',
            $this->status !== 'confirmed' => 'This booking has not been paid for yet.',
            $this->checked_in_at !== null => 'Already checked in at ' . $this->checked_in_at->format('g:i A, j M') . '.',
            ! $this->starts_at->isToday() => 'This booking is for ' . $this->starts_at->format('l, j F') . ', not today.',
            default => null,
        };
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
    public static function slotTaken(int $courtId, $start, $end, bool $lock = false): bool
    {
        return static::withoutGlobalScopes()->where('court_id', $courtId)
            ->holdsSlot()
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->exists();
    }

    /**
     * The only safe way to create a booking. Everyone booking this court queues on its row lock,
     * so when two people ask for the same hour at the same moment, the second finds it taken.
     *
     * @throws SlotTakenException
     */
    public static function reserve(Court $court, $start, $end, array $attributes): self
    {
        return DB::transaction(function () use ($court, $start, $end, $attributes) {
            Court::withoutGlobalScopes()->whereKey($court->id)->lockForUpdate()->first();

            if (static::slotTaken($court->id, $start, $end, lock: true)) {
                throw new SlotTakenException;
            }

            $booking = new static($attributes + ['court_id' => $court->id, 'starts_at' => $start, 'ends_at' => $end]);
            $booking->tenant_id = $court->tenant_id;
            $booking->save();

            return $booking;
        });
    }
}
