<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Akun nonaktif langsung keluar; kata sandi sementara wajib diganti sebelum memakai fitur lain. */
class EnsureAccountReady
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['ok' => false, 'reason' => 'inactive', 'message' => 'Akun dinonaktifkan.'], 401)
                : redirect()->route('login')->with('error', 'Akun ini dinonaktifkan. Hubungi admin sekolah.');
        }

        if ($user->must_change_password && ! $request->routeIs('password.change', 'password.change.save', 'logout')) {
            return redirect()->route('password.change');
        }

        return $next($request);
    }
}
