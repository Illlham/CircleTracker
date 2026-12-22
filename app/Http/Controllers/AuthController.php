<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\NomorWa;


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
        $request->merge(['no_wa' => NomorWa::normalisasi($request->input('no_wa')) ?? $request->input('no_wa')]);

        $validated = $request->validate([
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'max:255', 'unique:users,email'],
            'no_wa'        => ['required', 'string', 'regex:/^628\d{8,11}$/'],
            'password'     => ['required', 'string', 'min:8', 'confirmed'],
        ],[
            'nama_lengkap.required' => 'Nama lengkap wajib diisi.',
            'email.required'        => 'Email wajib diisi.',
            'email.email'           => 'Format email tidak valid.',
            'email.unique'          => 'Email ini sudah terdaftar.',
            'no_wa.required'        => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex'           => 'Nomor WhatsApp tidak valid. Contoh: 0812-3456-7890.',
            'password.required'     => 'Kata sandi wajib diisi.',
            'password.min'          => 'Kata sandi minimal 8 karakter.',
            'password.confirmed'    => 'Konfirmasi kata sandi tidak cocok.',
        ]);

         $user = User::create([
             'nama_lengkap' => $validated['nama_lengkap'],
             'email'        => $validated['email'],
             'no_wa'        => $validated['no_wa'],
             'password'     => $validated['password'],
             'status_akun'  => 'aktif',
        ]);


        event(new \Illuminate\Auth\Events\Registered($user));

        Auth::login($user);

        return redirect()->route('verification.notice')
            ->with('success', 'Akun berhasil dibuat. Kami mengirim tautan verifikasi ke email Anda.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
