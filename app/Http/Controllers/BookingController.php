<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(): View
    {
        return view('bookings.index', [
            'bookings' => Booking::with('court')->orderByDesc('starts_at')->limit(100)->get(),
            'courts' => Court::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->tenant_id, 403);

        // Court::query() is tenant-scoped, so another venue's court id fails validation.
        $data = $request->validate([
            'court_id' => ['required', Rule::in(Court::pluck('id')->all())],
            'customer_name' => ['required', 'string', 'max:100'],
            'starts_at' => ['required', 'date', 'after:now'],
            'hours' => ['required', 'integer', 'min:1', 'max:6'],
        ]);

        $court = Court::findOrFail($data['court_id']);
        $start = Carbon::parse($data['starts_at']);
        $end = $start->copy()->addHours((int) $data['hours']);

        if (Booking::slotTaken($court->id, $start, $end)) {
            return back()->withInput()->withErrors(['starts_at' => 'That court is already booked for this time.']);
        }

        Booking::create([
            'court_id' => $court->id,
            'user_id' => $request->user()->id,
            'customer_name' => $data['customer_name'],
            'starts_at' => $start,
            'ends_at' => $end,
            'total_cents' => $court->hourly_rate_cents * (int) $data['hours'],
        ]);

        return back()->with('status', 'Booking confirmed.');
    }

    /** Cash/transfer received at the venue. */
    public function markPaid(Booking $booking): RedirectResponse
    {
        abort_unless($booking->status === 'confirmed' && $booking->payment_status === 'unpaid', 422);

        $booking->update(['payment_status' => 'paid', 'paid_at' => now()]);

        return back()->with('status', 'Marked as paid.');
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $booking->cancel();

        return back()->with('status', 'Booking cancelled.');
    }
}
