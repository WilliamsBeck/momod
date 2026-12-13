<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureUserIsActive
{
    // Dipasang di grup route yang wajib login
    // User yang dinonaktifkan waktu masih login langsung ditendang keluar
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();

            // sama seperti logout biasa
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors(['username' => 'Akun Anda dinonaktifkan.']);
        }

        return $next($request);
    }
}
