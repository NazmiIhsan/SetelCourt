<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Payments\Payments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Fake checkout (TEST ONLY). Exists only while PAYMENT_DRIVER=dummy; a real gateway replaces this. */
class DummyPaymentController extends Controller
{
    private function pending(string $ref): Booking
    {
        abort_unless(Payments::isDummy(), 404);

        return Booking::withoutGlobalScopes()->with(['court', 'tenant'])->where('payment_ref', $ref)->firstOrFail();
    }

    public function show(string $ref): View|RedirectResponse
    {
        $booking = $this->pending($ref);

        if ($booking->status === 'confirmed') {
            return redirect()->route('public.confirmed', [$booking->tenant->slug, $booking->id])->with('token_ok', $booking->id);
        }
        if ($booking->status !== 'pending' || $booking->isHoldExpired()) {
            return redirect()->route('public.venue', $booking->tenant->slug)->withErrors(['hour' => 'That checkout has expired. Please pick a time again.']);
        }

        return view('public.pay-dummy', ['booking' => $booking, 'tenant' => $booking->tenant]);
    }

    public function complete(Request $request, string $ref): RedirectResponse
    {
        $booking = $this->pending($ref);
        $slug = $booking->tenant->slug;
        $outcome = $request->validate(['outcome' => ['required', 'in:pay,fail,cancel']])['outcome'];

        if ($booking->status !== 'pending') {
            return redirect()->route('pay.dummy', $ref); // already settled; show() routes the player
        }

        if ($booking->isHoldExpired()) {
            $booking->update(['status' => 'cancelled', 'payment_status' => 'expired']);

            return redirect()->route('public.venue', $slug)->withErrors(['hour' => 'Your slot hold expired before payment. Please pick a time again.']);
        }

        if ($outcome === 'pay') {
            $booking->markPaid();

            return redirect()->route('public.confirmed', [$slug, $booking->id])->with('token_ok', $booking->id);
        }

        // Failed or cancelled: release the slot.
        $booking->update(['status' => 'cancelled', 'payment_status' => $outcome === 'fail' ? 'failed' : 'expired', 'hold_expires_at' => null]);

        return redirect()->route('public.venue', $slug)->withErrors([
            'hour' => $outcome === 'fail' ? 'Payment failed. You have not been charged. Please try again.' : 'Payment cancelled.',
        ]);
    }
}
