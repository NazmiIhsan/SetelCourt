<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ImpersonationController extends Controller
{
    public function stop(Request $request): RedirectResponse
    {
        $admin = User::find($request->session()->pull('impersonator_id'));
        abort_unless($admin && $admin->hasRole('super_admin') && ! $admin->disabled_at, 403);

        Auth::login($admin);

        return redirect()->route('admin.users');
    }
}
