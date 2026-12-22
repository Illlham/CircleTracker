<?php

namespace App\Http\Controllers;

use App\Support\NomorWa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman profil dan pengaturan penjamin default pengguna.
     */
    public function edit()
    {
        return view('profil.edit', [
            'user' => Auth::user(),
        ]);
    }

    /**
     * Perbarui data diri, alamat, dan alat penjamin default pengguna.
     */
    public function update(Request $request)
    {
        $user = Auth::user();

        $request->merge([
            'no_wa' => NomorWa::normalisasi($request->input('no_wa')) ?? $request->input('no_wa'),
        ]);

        $validated = $request->validate([
            'nama_lengkap'               => ['required', 'string', 'max:255'],
            'no_wa'                      => ['required', 'string', 'regex:/^628\d{8,11}$/'],
            'alamat'                     => ['nullable', 'string', 'max:1000'],
            'foto_profil'                => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'jenis_jaminan_default'      => ['nullable', 'string', 'max:100'],
            'keterangan_jaminan_default' => ['nullable', 'string', 'max:255'],
            'foto_jaminan_default'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama_lengkap.required'      => 'Nama lengkap wajib diisi.',
            'no_wa.required'             => 'Nomor WhatsApp wajib diisi.',
            'no_wa.regex'                => 'Nomor WhatsApp tidak valid. Contoh: 0812-3456-7890.',
            'foto_profil.image'          => 'Foto profil harus berupa gambar.',
            'foto_jaminan_default.image' => 'Foto jaminan default harus berupa gambar.',
        ]);

        $fotoProfilPath = $user->foto_profil;
        if ($request->hasFile('foto_profil')) {
            $newPath = $request->file('foto_profil')->store('profil', 'public');
            if ($fotoProfilPath && Storage::disk('public')->exists($fotoProfilPath)) {
                Storage::disk('public')->delete($fotoProfilPath);
            }
            $fotoProfilPath = $newPath;
        }

        $fotoJaminanPath = $user->foto_jaminan_default;
        if ($request->hasFile('foto_jaminan_default')) {
            $newJaminan = $request->file('foto_jaminan_default')->store('jaminan_default', 'public');
            if ($fotoJaminanPath && Storage::disk('public')->exists($fotoJaminanPath)) {
                Storage::disk('public')->delete($fotoJaminanPath);
            }
            $fotoJaminanPath = $newJaminan;
        }

        $user->update([
            'nama_lengkap'               => $validated['nama_lengkap'],
            'no_wa'                      => $validated['no_wa'],
            'alamat'                     => $validated['alamat'] ? trim($validated['alamat']) : null,
            'foto_profil'                => $fotoProfilPath,
            'jenis_jaminan_default'      => $validated['jenis_jaminan_default'] ? trim($validated['jenis_jaminan_default']) : null,
            'keterangan_jaminan_default' => $validated['keterangan_jaminan_default'] ? trim($validated['keterangan_jaminan_default']) : null,
            'foto_jaminan_default'       => $fotoJaminanPath,
        ]);

        return back()->with('success', 'Profil dan data penjamin default berhasil disimpan.');
    }
}
