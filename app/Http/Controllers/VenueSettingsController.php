<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VenueSettingsController extends Controller
{
    public function edit(Request $request): View
    {
        abort_unless($request->user()->tenant, 403);

        return view('settings', ['tenant' => $request->user()->tenant]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        abort_unless($tenant && $request->user()->hasRole('tenant_owner'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'opens_at' => ['required', 'integer', 'between:0,23'],
            'closes_at' => ['required', 'integer', 'between:1,24', 'gt:opens_at'],
        ]);

        $tenant->update($data);

        return back()->with('status', 'Settings saved.');
    }
}
