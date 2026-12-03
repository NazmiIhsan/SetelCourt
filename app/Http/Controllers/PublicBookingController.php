<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use App\Payments\Payments;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Player-facing booking at /v/{slug}. Guests have no tenant scope, so every
 * query here is explicitly limited to the venue in the URL.
 */
class PublicBookingController extends Controller
{
    private function venue(string $slug): Tenant
    {
        return Tenant::where('slug', $slug)->firstOrFail();
    }

    public function show(Request $request, string $slug): View
    {
        $tenant = $this->venue($slug);
        $courts = Court::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('is_active', true)->orderBy('name')->get();

        $date = $this->parseDate($request->query('date')) ?? today();
        $courtId = (int) $request->query('court', $courts->first()?->id);
        $court = $courts->firstWhere('id', $courtId) ?? $courts->first();

        return view('public.venue', [
            'tenant' => $tenant,
            'courts' => $courts,
            'court' => $court,
            'date' => $date,
            'open' => $tenant->isActive(),
            'slots' => $court && $tenant->isActive() ? $this->slotsFor($tenant, $court, $date) : [],
            'maxDays' => config('booking.max_days_ahead'),
            'online' => Payments::enabled(),
            'testMode' => Payments::isDummy(),
        ]);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $tenant = $this->venue($slug);
        abort_unless($tenant->isActive(), 403, 'This venue is not accepting bookings right now.');

        $data = $request->validate([
            'court_id' => ['required', 'integer'],
            'date' => ['required', 'date_format:Y-m-d'],
            'hour' => ['required', 'integer', 'between:' . $tenant->opens_at . ',' . ($tenant->closes_at - 1)],
            'hours' => ['required', 'integer', 'between:1,' . config('booking.max_hours')],
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_email' => ['nullable', 'email', 'max:255'],
        ]);

        $start = Carbon::parse($data['date'])->setTime((int) $data['hour'], 0);
        $end = $start->copy()->addHours((int) $data['hours']);

        if ($start->isPast() || $start->gt(today()->addDays(config('booking.max_days_ahead')))) {
            throw ValidationException::withMessages(['date' => 'Choose a time within the bookable window.']);
        }
        if ($end->gt($start->copy()->setTime($tenant->closes_at, 0))) {
            throw ValidationException::withMessages(['hours' => 'That runs past closing time.']);
        }

        $gateway = Payments::gateway();

        $booking = DB::transaction(function () use ($tenant, $data, $start, $end, $gateway) {
            // Lock the court row so two players can't grab the same slot at once.
            $court = Court::withoutGlobalScopes()
                ->where('tenant_id', $tenant->id)->where('is_active', true)
                ->whereKey($data['court_id'])->lockForUpdate()->first();

            if (! $court) {
                throw ValidationException::withMessages(['court_id' => 'Court not found.']);
            }
            if (Booking::slotTaken($court->id, $start, $end)) {
                throw ValidationException::withMessages(['hour' => 'Sorry, that time was just taken. Pick another.']);
            }

            $booking = new Booking([
                'court_id' => $court->id,
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'] ?? null,
                'starts_at' => $start,
                'ends_at' => $end,
                'total_cents' => $court->hourly_rate_cents * (int) $data['hours'],
                'source' => 'online',
            ]);
            // With online payment on, hold the slot as 'pending' until the player pays. Free courts skip checkout.
            if ($gateway && $booking->total_cents > 0) {
                $booking->fill([
                    'status' => 'pending',
                    'payment_status' => 'pending',
                    'payment_ref' => Str::random(40),
                    'hold_expires_at' => now()->addMinutes(config('payments.hold_minutes')),
                ]);
            }
            $booking->tenant_id = $tenant->id;
            $booking->save();

            return $booking;
        });

        if ($booking->status === 'pending') {
            return redirect()->away($gateway->checkoutUrl($booking));
        }

        // Pay-at-venue: confirmed straight away.
        $booking->notifyConfirmed();

        return redirect()->route('public.confirmed', [$slug, $booking->id])->with('token_ok', $booking->id);
    }

    public function confirmed(string $slug, int $booking): View
    {
        // Only reachable straight after booking (flash); avoids exposing other players' details by id.
        abort_unless((int) session('token_ok') === $booking, 404);

        $b = Booking::withoutGlobalScopes()->with('court')->findOrFail($booking);
        abort_unless($b->tenant->slug === $slug, 404);

        return view('public.confirmed', ['tenant' => $b->tenant, 'booking' => $b]);
    }

    /** @return list<array{hour:int,label:string,free:bool}> */
    private function slotsFor(Tenant $tenant, Court $court, Carbon $date): array
    {
        $taken = Booking::withoutGlobalScopes()
            ->where('court_id', $court->id)->holdsSlot()
            ->where('starts_at', '<', $date->copy()->endOfDay())
            ->where('ends_at', '>', $date->copy()->startOfDay())
            ->get();

        $slots = [];
        for ($h = $tenant->opens_at; $h < $tenant->closes_at; $h++) {
            $start = $date->copy()->setTime($h, 0);
            $end = $start->copy()->addHour();
            $busy = $taken->contains(fn ($b) => $b->starts_at < $end && $b->ends_at > $start);
            $slots[] = ['hour' => $h, 'label' => $start->format('g:i A'), 'free' => ! $busy && $start->isFuture()];
        }

        return $slots;
    }

    private function parseDate(?string $value): ?Carbon
    {
        try {
            $d = $value ? Carbon::createFromFormat('Y-m-d', $value)->startOfDay() : null;
        } catch (\Throwable) {
            return null;
        }

        return ($d && $d->gte(today()) && $d->lte(today()->addDays(config('booking.max_days_ahead')))) ? $d : null;
    }
}
