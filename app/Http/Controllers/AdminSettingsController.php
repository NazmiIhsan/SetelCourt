<?php

namespace App\Http\Controllers;

use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'trialDays' => PlatformSettings::trialDays(),
            'opensAt' => PlatformSettings::defaultOpensAt(),
            'closesAt' => PlatformSettings::defaultClosesAt(),
            'plans' => PlatformSettings::plans(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $keys = array_keys(config('plans.plans'));

        $data = $request->validate([
            'trial_days' => ['required', 'integer', 'between:0,365'],
            'opens_at' => ['required', 'integer', 'between:0,23'],
            'closes_at' => ['required', 'integer', 'between:1,24', 'gt:opens_at'],
            'plans' => ['required', 'array'],
            'plans.*.price_myr' => ['required', 'integer', 'min:0'],
            'plans.*.max_courts' => ['nullable', 'integer', 'min:1'], // blank = unlimited
        ]);

        PlatformSettings::set('trial_days', (int) $data['trial_days']);
        PlatformSettings::set('opens_at', (int) $data['opens_at']);
        PlatformSettings::set('closes_at', (int) $data['closes_at']);
        PlatformSettings::set('plans', collect($data['plans'])->only($keys)->map(fn ($p) => [
            'price_myr' => (int) $p['price_myr'],
            'max_courts' => ($p['max_courts'] ?? '') === '' ? null : (int) $p['max_courts'],
        ])->all());

        return back()->with('status', 'Platform settings saved. New venues use the new defaults; existing venues keep their hours.');
    }
}
