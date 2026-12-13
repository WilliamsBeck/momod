<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureUserIsActive
{
    // Dipasang di grup route yang wajib login (routes/web.php).
    // User yang dinonaktifkan saat masih login langsung dikeluarkan di permintaan berikutnya.
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();

            // Hapus isi sesi dan buat token CSRF baru, sama seperti logout biasa
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/login')->withErrors(['username' => 'Akun Anda dinonaktifkan.']);
        }

        return $next($request);
    }
}
