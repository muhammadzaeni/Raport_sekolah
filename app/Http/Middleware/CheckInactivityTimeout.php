<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckInactivityTimeout
{
    public const TIMEOUT_SECONDS = 600; // 10 menit

    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $now = now()->timestamp;
            $lastActivity = (int) $request->session()->get('last_activity_at', 0);

            if ($lastActivity > 0 && ($now - $lastActivity) > self::TIMEOUT_SECONDS) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()
                    ->route('login')
                    ->withErrors(['username' => 'Sesi Anda berakhir otomatis karena tidak ada aktivitas selama 10 menit. Silakan login kembali.']);
            }

            $request->session()->put('last_activity_at', $now);
        }

        return $next($request);
    }
}
