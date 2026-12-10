<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Retailer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class RetailerAuthController extends Controller
{
    public function showLogin()
    {
        if (auth('retailer')->check()) {
            return redirect()->route('retailer.dashboard');
        }

        return view('auth.retailer-login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:180'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($data['login']);
        $retailer = Retailer::query()
            ->where('portal_enabled', true)
            ->where(function ($q) use ($login) {
                $q->whereRaw('LOWER(email) = ?', [mb_strtolower($login)])
                    ->orWhereRaw('LOWER(reference_code) = ?', [mb_strtolower($login)]);
            })
            ->first();

        if (! $retailer || ! $retailer->password || ! Hash::check($data['password'], $retailer->password)) {
            return back()->withErrors(['login' => 'Invalid retailer credentials or portal access is disabled.'])->onlyInput('login');
        }

        Auth::guard('retailer')->login($retailer, $request->boolean('remember'));
        $retailer->update(['portal_last_login_at' => now()]);
        $request->session()->regenerate();

        return redirect()->route('retailer.dashboard');
    }

    public function demoLogin(Request $request)
    {
        $retailer = Retailer::query()
            ->where('portal_enabled', true)
            ->whereNotNull('password')
            ->orderBy('id')
            ->first();

        if (! $retailer) {
            return back()->withErrors(['login' => 'No demo retailer portal account is configured.']);
        }

        Auth::guard('retailer')->login($retailer);
        $retailer->update(['portal_last_login_at' => now()]);
        $request->session()->regenerate();

        return redirect()->route('retailer.dashboard');
    }

    public function logout(Request $request)
    {
        Auth::guard('retailer')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('retailer.login');
    }
}