<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, true)) {
            $user = Auth::user();
            if (! in_array($user->role, ['admin', 'superadmin'], true)) {
                Auth::logout();
                return back()->withErrors([
                    'email' => 'Portal web ini khusus Admin Wilayah & Super Admin. Customer/Driver silakan login di aplikasi Android.',
                ]);
            }

            if (! $user->is_active) {
                Auth::logout();
                return back()->withErrors(['email' => 'Akun admin Anda sedang dinonaktifkan oleh Super Admin.']);
            }

            $request->session()->regenerate();

            return $user->role === 'superadmin'
                ? redirect()->route('superadmin.dashboard')
                : redirect()->route('admin.dashboard');
        }

        return back()->withErrors(['email' => 'Email atau kata sandi salah.'])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
