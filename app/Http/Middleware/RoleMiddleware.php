<?php

namespace App\Http\Middleware;

use App\Models\Komunitas;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Pastikan pengguna aktif dan terdaftar sebagai anggota aktif (serta role sesuai jika disyaratkan)
     * di komunitas pada route {komunitas}.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        if ($user->status_akun !== 'aktif') {
            Auth::logout();
            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda berstatus nonaktif.',
            ]);
        }

        $komunitasParam = $request->route('komunitas');
        if (!$komunitasParam) {
            return redirect()->route('beranda');
        }

        $komunitas = $komunitasParam instanceof Komunitas
            ? $komunitasParam
            : Komunitas::findOrFail($komunitasParam);

        $keanggotaan = $user->keanggotaanDi($komunitas);

        if (!$keanggotaan || $keanggotaan->status_anggota !== 'aktif') {
            abort(403, 'Anda bukan anggota aktif di komunitas ini.');
        }

        if (!empty($roles) && !in_array($keanggotaan->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman pengelolaan komunitas ini.');
        }

        return $next($request);
    }
}
