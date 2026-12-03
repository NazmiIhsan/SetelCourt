<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminBookingController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $bookings = Booking::withoutGlobalScopes()->with(['court', 'tenant'])
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('customer_name', 'like', "%{$q}%")->orWhere('customer_phone', 'like', "%{$q}%")))
            ->when($request->query('venue'), fn ($query, $v) => $query->where('tenant_id', $v))
            ->when(in_array($request->query('status'), ['confirmed', 'cancelled'], true), fn ($query) => $query->where('status', $request->query('status')))
            ->latest('starts_at')->limit(200)->get();

        return view('admin.bookings', ['bookings' => $bookings, 'venues' => Tenant::orderBy('name')->get(['id', 'name']), 'q' => $q]);
    }

    public function cancel(int $booking): RedirectResponse
    {
        Booking::withoutGlobalScopes()->findOrFail($booking)->cancel();

        return back()->with('status', 'Booking cancelled.');
    }
}
