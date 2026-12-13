<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            $user = Auth::user();

            if ($user->status_akun !== 'aktif') {
                Auth::logout();
                return back()->withErrors([
                    'email' => 'Akun Anda berstatus nonaktif. Silakan hubungi pengelola.',
                ])->onlyInput('email');
            }

            return redirect()->intended(route('beranda'));
        }

        return back()->withErrors([
            'email' => 'Email atau kata sandi tidak sesuai.',
        ])->onlyInput('email');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_wa'        => ['required', 'string', 'max:20'],
            'password'     => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::create([
            'nama_lengkap' => $validated['nama_lengkap'],
            'email'        => $validated['email'],
            'no_wa'        => $validated['no_wa'],
            'password'     => $validated['password'],
            'status_akun'  => 'aktif',
        ]);

        Auth::login($user);

        return redirect()->route('beranda')
            ->with('success', 'Akun berhasil dibuat! Silakan buat komunitas baru atau gabung dengan kode undangan.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
