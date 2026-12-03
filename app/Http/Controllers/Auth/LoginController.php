<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    // Tampilkan form login
    public function showLogin()
    {
        return view('auth.login');
    }

    // Proses login
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required',
        ]);

        // Login hanya berhasil kalau username dan password cocok DAN akun masih aktif
        if (Auth::attempt([
            'username' => $credentials['username'],
            'password' => $credentials['password'],
            'is_active' => true,
        ])) {
            // Ganti ID sesi supaya sesi lama tidak bisa dipakai orang lain
            $request->session()->regenerate();

            // Kembali ke halaman yang tadi mau dibuka, atau ke dashboard
            return redirect()->intended('/dashboard');
        }

        return back()
            ->withErrors(['username' => 'Username atau password salah, atau akun nonaktif.'])
            ->onlyInput('username');
    }

    // Keluar
    public function logout(Request $request)
    {
        Auth::logout();

        // Hapus isi sesi dan buat token CSRF baru
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
