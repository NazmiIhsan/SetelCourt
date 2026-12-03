<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Platform-level view of every venue. Super admins only (see routes). */
class AdminVenueController extends Controller
{
    public function index(): View
    {
        return view('admin.venues', [
            'tenants' => Tenant::withCount(['courts', 'bookings'])->latest()->get(),
            'stats' => [
                'venues' => Tenant::count(),
                'active' => Tenant::where('subscription_status', 'active')->count(),
                'trialing' => Tenant::where('subscription_status', 'trialing')->where('trial_ends_at', '>', now())->count(),
            ],
        ]);
    }

    public function update(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate(['action' => ['required', Rule::in(['suspend', 'reactivate', 'extend_trial'])]]);

        match ($data['action']) {
            'suspend' => $tenant->update(['subscription_status' => 'canceled']),
            'reactivate' => $tenant->update(['subscription_status' => 'active']),
            'extend_trial' => $tenant->update([
                'subscription_status' => 'trialing',
                'trial_ends_at' => now()->addDays(config('plans.trial_days')),
            ]),
        };

        return back()->with('status', "{$tenant->name}: {$data['action']} done.");
    }
}
