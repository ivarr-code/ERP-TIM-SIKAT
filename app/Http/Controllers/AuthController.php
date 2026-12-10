<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $demoUsers = User::with('location')->orderBy('id')->get();

        return view('auth.login', compact('demoUsers'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            return redirect()->intended(route('dashboard'))
                ->with('success', "Selamat datang, {$user->name} ({$user->roleLabel()}).");
        }

        return back()->withErrors([
            'email' => 'Email atau password tidak sesuai. Password default demo: password',
        ])->onlyInput('email');
    }

    public function demoLogin(User $user, Request $request): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', "Berhasil masuk sebagai {$user->name} — Role: {$user->roleLabel()}.");
    }

    public function switchRole(Request $request): RedirectResponse
    {
        $request->validate([
            'role' => ['required', 'in:admin,purchasing,manager,warehouse,sales'],
        ]);

        $targetUser = User::where('role', $request->string('role'))->first();
        if (! $targetUser) {
            return back()->with('error', 'User untuk role tersebut tidak ditemukan.');
        }

        Auth::login($targetUser);
        $request->session()->regenerate();

        return back()->with('success', "Quick Switch Role aktif: {$targetUser->name} ({$targetUser->roleLabel()}).");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sesi SAP-Style ERP.');
    }
}
