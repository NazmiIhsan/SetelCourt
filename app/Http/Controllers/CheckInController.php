<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Front desk: scan a player's QR code (or type it) and mark them as arrived. */
class CheckInController extends Controller
{
    /** Venue staff only ever see their own venue; the super admin sees all. */
    private function find(Request $request, string $code): ?Booking
    {
        $user = $request->user();

        return Booking::withoutGlobalScopes()->with(['court', 'tenant'])
            ->where('checkin_code', strtoupper($code))
            ->when(! $user->hasRole('super_admin'), fn ($q) => $q->where('tenant_id', $user->tenant_id))
            ->first();
    }

    /** Checked-in bookings still on court (or just finished), polled by the timers. */
    public function live(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('super_admin');

        $bookings = Booking::withoutGlobalScopes()->with(['court', 'tenant'])
            ->where('status', 'confirmed')
            ->whereNotNull('checked_in_at')
            ->whereDate('starts_at', today())
            ->where('ends_at', '>', now()->subMinutes(10))
            ->when(! $isAdmin, fn ($q) => $q->where('tenant_id', $user->tenant_id))
            ->orderBy('ends_at')
            ->get();

        return response()->json([
            'now' => now()->toIso8601String(),
            'warn_minutes' => config('booking.ending_soon_minutes'),
            'bookings' => $bookings->map(fn (Booking $b) => [
                'id' => $b->id,
                'court' => $b->court->name . ($isAdmin ? ' · ' . $b->tenant->name : ''),
                'customer' => $b->customer_name,
                'starts_at' => $b->starts_at->toIso8601String(),
                'ends_at' => $b->ends_at->toIso8601String(),
            ]),
        ]);
    }

    public function index(Request $request): View|RedirectResponse
    {
        if ($code = trim((string) $request->query('code'))) {
            return $this->find($request, $code)
                ? redirect()->route('checkin.show', strtoupper($code))
                : redirect()->route('checkin.index')->withErrors(['code' => 'No booking with that code at your venue.']);
        }

        return view('checkin.index');
    }

    public function show(Request $request, string $code): View
    {
        $booking = $this->find($request, $code);
        abort_unless($booking, 404);

        return view('checkin.show', ['booking' => $booking, 'problem' => $booking->checkInProblem()]);
    }

    public function store(Request $request, string $code): RedirectResponse
    {
        $booking = $this->find($request, $code);
        abort_unless($booking, 404);

        if ($problem = $booking->checkInProblem()) {
            return redirect()->route('checkin.show', $booking->checkin_code)->withErrors(['code' => $problem]);
        }

        $booking->forceFill(['checked_in_at' => now()])->save();

        return redirect()->route('checkin.show', $booking->checkin_code)->with('status', $booking->customer_name . ' is checked in.');
    }
}
