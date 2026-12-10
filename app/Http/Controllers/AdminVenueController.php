<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Mail\VenueWelcome;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Platform-level control of venues. Super admins only (see routes). */
class AdminVenueController extends Controller
{
    public function index(): View
    {
        return view('admin.venues', [
            'plans' => PlatformSettings::plans(),
            'tenants' => Tenant::withCount(['courts', 'bookings'])->latest()->get(),
            'stats' => [
                'venues' => Tenant::count(),
                'active' => Tenant::where('subscription_status', 'active')->count(),
                'trialing' => Tenant::where('subscription_status', 'trialing')->where('trial_ends_at', '>', now())->count(),
            ],
        ]);
    }

    /** Set up a company for them: venue + owner account, and an email to choose a password. */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'venue_name' => ['required', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'plan' => ['required', Rule::in(array_keys(PlatformSettings::plans()))],
        ]);

        [$tenant, $owner] = DB::transaction(function () use ($data) {
            $tenant = Tenant::createForVenue($data['venue_name']);
            $tenant->update(['plan' => $data['plan']]);

            $owner = User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make(Str::random(40)), // never shown; the owner picks their own
            ]);
            $owner->assignRole(Role::findOrCreate('tenant_owner'));

            return [$tenant, $owner];
        });

        try {
            Mail::to($owner->email)->queue(new VenueWelcome($owner, $tenant, Password::createToken($owner)));
            $note = "Welcome email sent to {$owner->email}.";
        } catch (\Throwable $e) {
            report($e);
            $note = 'The welcome email could not be sent. Use "Send reset link" on the Users page.';
        }

        return redirect()->route('admin.venues.show', $tenant)->with('status', "{$tenant->name} created. {$note}");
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
