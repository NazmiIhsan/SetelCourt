<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Venue owner's home. Models are tenant-scoped, so every figure is this venue's only. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $tenant = $user->tenant;

        if (! $tenant) {
            return view('dashboard', ['tenant' => null]);
        }

        $courts = Court::where('is_active', true)->orderBy('name')->get();
        $confirmed = fn () => Booking::where('status', 'confirmed');

        $today = today();
        $todays = $confirmed()->with('court')->whereBetween('starts_at', [$today, $today->copy()->endOfDay()])->orderBy('starts_at')->get();

        $revenue = fn (Carbon $from, Carbon $to) => (int) $confirmed()->whereBetween('starts_at', [$from, $to])->sum('total_cents');

        // Booked hours today vs. hours the courts are open
        $openHours = max(0, $tenant->closes_at - $tenant->opens_at) * $courts->count();
        $bookedHours = $todays->sum(fn ($b) => $b->starts_at->diffInMinutes($b->ends_at) / 60);

        // Next 7 days, including today
        $week = collect(range(0, 6))->map(function ($i) use ($confirmed) {
            $day = today()->addDays($i);

            return [
                'day' => $day,
                'count' => $confirmed()->whereBetween('starts_at', [$day, $day->copy()->endOfDay()])->count(),
            ];
        });

        $recentOnline = Booking::with('court')->where('source', 'online')->latest()->limit(5)->get();

        return view('dashboard', [
            'tenant' => $tenant,
            'courts' => $courts,
            'todays' => $todays,
            'upcomingCount' => $confirmed()->where('starts_at', '>=', now())->count(),
            'revenueToday' => $revenue($today, $today->copy()->endOfDay()),
            'revenueWeek' => $revenue(now()->startOfWeek(), now()->endOfWeek()),
            'revenueMonth' => $revenue(now()->startOfMonth(), now()->endOfMonth()),
            'receivedMonth' => (int) Booking::where('status', 'confirmed')->where('payment_status', 'paid')->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('total_cents'),
            'utilization' => $openHours > 0 ? (int) round($bookedHours / $openHours * 100) : 0,
            'week' => $week,
            'weekMax' => max(1, $week->max('count')),
            'recentOnline' => $recentOnline,
            'trialDaysLeft' => $tenant->subscription_status === 'trialing' && $tenant->trial_ends_at
                ? max(0, (int) ceil(now()->floatDiffInDays($tenant->trial_ends_at, false))) : null,
        ]);
    }
}
