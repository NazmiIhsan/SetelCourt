<?php

namespace App\Http\Controllers;

use App\Models\Court;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourtController extends Controller
{
    public function index(): View
    {
        return view('courts.index', ['courts' => Court::with('rates')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        abort_unless($tenant, 403);

        if (! $tenant->canAddCourt()) {
            return back()->withErrors(['name' => 'Court limit reached for your plan. Upgrade to add more.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'hourly_rate' => ['required', 'numeric', 'min:0'],
        ]);

        Court::create([
            'name' => $data['name'],
            'hourly_rate_cents' => (int) round($data['hourly_rate'] * 100),
        ]);

        return back()->with('status', 'Court added.');
    }

    public function update(Request $request, Court $court): RedirectResponse
    {
        $data = $request->validate(['hourly_rate' => ['required', 'numeric', 'min:0', 'max:100000']]);
        $court->update(['hourly_rate_cents' => (int) round($data['hourly_rate'] * 100)]);

        return back()->with('status', 'Normal rate updated.');
    }

    public function destroy(Court $court): RedirectResponse
    {
        $court->delete();

        return back()->with('status', 'Court removed.');
    }
}
