<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The player's own page for one booking. No login: the signed link is the key. */
class TicketController extends Controller
{
    public function show(Request $request, int $booking): View|JsonResponse
    {
        $booking = Booking::withoutGlobalScopes()->with(['court', 'tenant'])->findOrFail($booking);

        // The page polls this same link to notice when the counter checks the player in.
        if ($request->wantsJson()) {
            return response()->json(['state' => $booking->ticketState(), 'now' => now()->toIso8601String()]);
        }

        return view('public.ticket', ['booking' => $booking, 'tenant' => $booking->tenant, 'state' => $booking->ticketState()]);
    }
}
