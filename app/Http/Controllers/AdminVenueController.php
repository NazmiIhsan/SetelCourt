<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Tenant;
use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Platform-level control of venues. Super admins only (see routes). */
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

    public function show(Tenant $tenant): View
    {
        $bookings = Booking::withoutGlobalScopes()->where('tenant_id', $tenant->id);

        return view('admin.venue', [
            'tenant' => $tenant,
            'users' => $tenant->users()->with('roles')->get(),
            'courts' => $tenant->courts()->get(),
            'recent' => (clone $bookings)->with('court')->latest('starts_at')->limit(15)->get(),
            'revenue' => (clone $bookings)->where('status', 'confirmed')->sum('total_cents'),
            'plans' => PlatformSettings::plans(),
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
                'trial_ends_at' => now()->addDays(PlatformSettings::trialDays()),
            ]),
        };

        return back()->with('status', "{$tenant->name}: {$data['action']} done.");
    }

    public function changePlan(Request $request, Tenant $tenant): RedirectResponse
    {
        $data = $request->validate([
            'plan' => ['required', Rule::in(array_keys(PlatformSettings::plans()))],
            'subscription_status' => ['required', Rule::in(['trialing', 'active', 'past_due', 'canceled'])],
        ]);

        $tenant->update($data);

        return back()->with('status', 'Plan updated.');
    }
}
