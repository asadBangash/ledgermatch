<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SuperAdmin;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SuperAdminAuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.superadmin-login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
            'otp' => ['required', 'string', 'min:4', 'max:6'],
        ]);

        if (! Auth::guard('superadmin')->attempt(['email' => $data['email'], 'password' => $data['password']], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Invalid Super Admin credentials.']);
        }

        $request->session()->regenerate();

        return redirect()->route('superadmin.dashboard');
    }

    public function demoLogin(Request $request, AuditLogService $audit)
    {
        $admin = SuperAdmin::query()->where('email', 'superadmin@ledgermatch.pk')->firstOrFail();
        Auth::guard('superadmin')->login($admin);
        $request->session()->regenerate();

        $audit->log('User Management', 'Signed into Super Admin Portal', actor: $admin, actorLabel: 'Super Admin (Demo)');

        return redirect()->route('superadmin.dashboard')->with('status', 'Signed in to Super Admin Portal.');
    }

    public function logout(Request $request)
    {
        Auth::guard('superadmin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('superadmin.login');
    }
}