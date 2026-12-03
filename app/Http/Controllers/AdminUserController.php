<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q'));

        $users = User::with(['tenant', 'roles'])
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")))
            ->orderBy('name')->limit(200)->get();

        return view('admin.users', ['users' => $users, 'q' => $q]);
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => "You can't disable your own account."]);
        }

        $user->forceFill(['disabled_at' => $user->disabled_at ? null : now()])->save();

        return back()->with('status', $user->email . ($user->disabled_at ? ' disabled.' : ' enabled.'));
    }

    public function resetLink(User $user): RedirectResponse
    {
        $status = Password::sendResetLink(['email' => $user->email]);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', "Password reset link sent to {$user->email}.")
            : back()->withErrors(['user' => 'Could not send reset link.']);
    }

    public function impersonate(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user()) || $user->hasRole('super_admin') || ! $user->tenant_id || $user->disabled_at) {
            return back()->withErrors(['user' => 'That account cannot be impersonated.']);
        }

        $request->session()->put('impersonator_id', $request->user()->id);
        Auth::login($user);

        return redirect()->route('dashboard');
    }
}
