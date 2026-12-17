<?php

namespace App\Http\Controllers;

use App\Models\DapodikSetting;
use App\Models\Sekolah;
use App\Models\TahunAjaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login', [
            'sekolah' => Sekolah::first(),
            'setting' => DapodikSetting::current(),
            'activeTahunAjaran' => TahunAjaran::active(),
            'tahunAjarans' => TahunAjaran::orderByDesc('kode_semester')->get(),
        ]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $loginField = filter_var($credentials['username'], FILTER_VALIDATE_EMAIL)
            ? 'email'
            : 'username';

        $attempt = [
            $loginField => $credentials['username'],
            'password' => $credentials['password'],
            'is_active' => true,
        ];

        if (! Auth::attempt($attempt, false)) {
            return back()
                ->withErrors(['username' => 'Username/Email atau password salah, atau akun dinonaktifkan.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();
        $request->session()->put('last_activity_at', now()->timestamp);
        $request->session()->flash('welcome_alert', 'Selamat datang, '.Auth::user()->name.'!');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
