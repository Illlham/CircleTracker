<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Komunitas;
use App\Models\KomunitasUser;
use App\Models\LaporanKomunitas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LaporanController extends Controller
{
    /**
     * Simpan laporan masalah baru dari anggota komunitas untuk ditindaklanjuti pengurus.
     */
    public function store(Request $request, Komunitas $komunitas)
    {
        if (Auth::user()->isAdminDi($komunitas)) {
            abort(403, 'Pengurus tidak dapat mengirim laporan. Tindak lanjuti laporan anggota lewat menu Kelola Komunitas.');
        }
        
        $validated = $request->validate([
            'judul_laporan'     => ['required', 'string', 'max:255'],
            'deskripsi_masalah' => ['required', 'string', 'max:2000'],
            'barang_id'         => ['nullable', 'integer', 'exists:barang,barang_id'],
            'terlapor_id'       => ['nullable', 'integer', 'exists:users,user_id'],
            'bukti_foto'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'judul_laporan.required'     => 'Judul laporan wajib diisi.',
            'deskripsi_masalah.required' => 'Deskripsi masalah wajib diisi.',
            'bukti_foto.image'           => 'Bukti foto harus berupa gambar.',
        ]);

        if (!empty($validated['barang_id'])) {
            $validBarang = Barang::where('barang_id', $validated['barang_id'])
                ->where('komunitas_id', $komunitas->komunitas_id)
                ->exists();
            if (!$validBarang) {
                return back()->withInput()->withErrors(['barang_id' => 'Barang yang dipilih bukan milik komunitas ini.']);
            }
        }

        if (!empty($validated['terlapor_id'])) {
            $validMember = KomunitasUser::where('komunitas_id', $komunitas->komunitas_id)
                ->where('user_id', $validated['terlapor_id'])
                ->exists();
            if (!$validMember) {
                return back()->withInput()->withErrors(['terlapor_id' => 'Pengguna terkait bukan anggota komunitas ini.']);
            }
        }

        $buktiPath = $request->hasFile('bukti_foto')
            ? $request->file('bukti_foto')->store('laporan', 'public')
            : null;

        LaporanKomunitas::create([
            'komunitas_id'      => $komunitas->komunitas_id,
            'pelapor_id'        => Auth::id(),
            'barang_id'         => $validated['barang_id'] ?? null,
            'terlapor_id'       => $validated['terlapor_id'] ?? null,
            'judul_laporan'     => $validated['judul_laporan'],
            'deskripsi_masalah' => $validated['deskripsi_masalah'],
            'bukti_foto'        => $buktiPath,
            'status_laporan'    => 'baru',
        ]);

        return back()->with('success', 'Laporan masalah berhasil dikirim ke pengelola komunitas.');
    }

    /**
     * Tindak lanjuti laporan masalah oleh pengurus komunitas (baru -> ditinjau -> selesai).
     */
    public function update(Request $request, Komunitas $komunitas, LaporanKomunitas $laporan)
    {
        if ((int) $laporan->komunitas_id !== (int) $komunitas->komunitas_id) {
            abort(404);
        }

        $validated = $request->validate([
            'status_laporan'  => ['required', 'in:baru,ditinjau,selesai'],
            'tanggapan_admin' => ['nullable', 'string', 'max:2000'],
        ]);

        $laporan->update([
            'status_laporan'  => $validated['status_laporan'],
            'tanggapan_admin' => $validated['tanggapan_admin'] ? trim($validated['tanggapan_admin']) : null,
        ]);

        return back()->with('success', 'Status laporan "' . $laporan->judul_laporan . '" berhasil diperbarui.');
    }
}
