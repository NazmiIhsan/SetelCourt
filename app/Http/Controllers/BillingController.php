<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Plan selection. NOTE: no payment provider yet — choosing a plan marks it active.
 * Replace activate() with a Stripe/Billplz checkout before charging real customers.
 */
class BillingController extends Controller
{
    public function show(Request $request): View
    {
        return view('billing', ['tenant' => $request->user()->tenant, 'plans' => \App\Support\PlatformSettings::plans()]);
    }

    public function activate(Request $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        abort_unless($tenant && $request->user()->hasRole('tenant_owner') && ! $request->session()->has('impersonator_id'), 403);

        $data = $request->validate(['plan' => ['required', Rule::in(array_keys(\App\Support\PlatformSettings::plans()))]]);
        $tenant->update(['plan' => $data['plan'], 'subscription_status' => 'active']);

        return redirect()->route('dashboard')->with('status', 'Plan updated.');
    }
}
