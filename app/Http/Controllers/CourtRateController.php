<?php

namespace App\Http\Controllers;

use App\Models\Court;
use App\Models\CourtRate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CourtRateController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->tenant_id, 403);

        $data = $request->validate([
            'court_id' => ['required', 'integer'],
            'all_courts' => ['nullable', 'boolean'],
            'label' => ['nullable', 'string', 'max:60'],
            'days' => ['required', 'array', 'min:1'],
            'days.*' => ['integer', 'between:1,7'],
            'start_hour' => ['required', 'integer', 'between:0,23'],
            'end_hour' => ['required', 'integer', 'between:1,24', 'gt:start_hour'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100000'],
        ]);

        // Court is tenant-scoped, so another venue's court id is simply not found.
        $courts = $request->boolean('all_courts') ? Court::all() : collect([Court::findOrFail($data['court_id'])]);

        foreach ($courts as $court) {
            CourtRate::create([
                'court_id' => $court->id,
                'label' => $data['label'] ?? null,
                'days' => array_values(array_unique(array_map('intval', $data['days']))),
                'start_hour' => (int) $data['start_hour'],
                'end_hour' => (int) $data['end_hour'],
                'rate_cents' => (int) round($data['rate'] * 100),
            ]);
        }

        return back()->with('status', 'Price rule added.');
    }

    public function destroy(CourtRate $rate): RedirectResponse
    {
        $rate->delete();

        return back()->with('status', 'Price rule removed.');
    }
}
