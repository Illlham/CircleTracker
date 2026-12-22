<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Komunitas;
use App\Models\KomunitasUser;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;
use App\Support\NomorWa;

class TransaksiController extends Controller
{
    /**
     * Tampilkan daftar transaksi 4 tahap pada komunitas aktif.
     */
    public function index(Request $request, Komunitas $komunitas)
    {
        $user = Auth::user();
        $keanggotaan = $user->keanggotaanDi($komunitas);
        $statusFilter = $request->query('status');

        $query = Transaksi::with(['barang.pemilik', 'peminjam'])
            ->whereHas('barang', fn($q) => $q->where('komunitas_id', $komunitas->komunitas_id));

        if (in_array($statusFilter, ['diajukan', 'disetujui', 'diterima', 'dikembalikan', 'ditolak'], true)) {
            $query->where('status_transaksi', $statusFilter);
        }

        $transaksiList = $query->latest('transaksi_id')->get();

        return view('transaksi.index', compact('user', 'komunitas', 'keanggotaan', 'transaksiList', 'statusFilter'));
    }

    /**
     * Form pengajuan pinjaman (mengisi otomatis data alamat & penjamin dari profil peminjam)
     * atau pencatatan peminjam pihak luar oleh pemilik barang.
     */
    public function create(Request $request, Komunitas $komunitas, ?Barang $barang = null)
    {
        $user = Auth::user();

        if (!$barang && $request->filled('barang_id')) {
            $barang = Barang::find($request->integer('barang_id'));
        }

        if ($barang) {
            if ((int) $barang->komunitas_id !== (int) $komunitas->komunitas_id || $barang->status_persetujuan !== 'disetujui') {
                abort(404);
            }

            if ($barang->status_barang !== 'tersedia') {
                return redirect()->route('komunitas.show', $komunitas)
                    ->withErrors(['msg' => 'Barang "' . $barang->nama_barang . '" sedang dipinjam dan belum tersedia.']);
            }
        }

        // Dua alur terpisah:
        //  - 'pinjam' : saya meminjam barang milik orang lain (barang milik sendiri tidak ditawarkan)
        //  - 'catat'  : saya pemilik barang dan mencatat peminjaman oleh orang lain (rekan / pihak luar)
        $mode = ($barang && (int) $barang->pemilik_id === (int) $user->user_id) ? 'catat' : 'pinjam';
        $isPengurus = $user->isAdminDi($komunitas);

        $barangQuery = Barang::with('pemilik')
            ->where('komunitas_id', $komunitas->komunitas_id)
            ->where('status_persetujuan', 'disetujui')
            ->where('status_barang', 'tersedia');

        $barangQuery = $mode === 'catat'
            ? $barangQuery->where('pemilik_id', $user->user_id)
            : $barangQuery->where('pemilik_id', '!=', $user->user_id);

        $barangTersedia = $barangQuery->orderBy('nama_barang')->get();

        $anggotaKomunitas = $komunitas->anggotaAktif()
            ->orderBy('users.nama_lengkap')
            ->get();

        $bisaCatatLuar = $mode === 'catat' || $isPengurus;

        if ($mode === 'catat') {
            // Pemilik tidak meminjam barangnya sendiri: pilihan peminjam hanya rekan lain
            $anggotaKomunitas = $anggotaKomunitas->where('user_id', '!=', $user->user_id)->values();
        } elseif (!$bisaCatatLuar) {
            // Anggota biasa hanya boleh meminjam atas namanya sendiri
            $anggotaKomunitas = $anggotaKomunitas->where('user_id', $user->user_id)->values();
        }

        return view('transaksi.create', [
            'user'             => $user,
            'komunitas'        => $komunitas,
            'selectedBarang'   => $barang,
            'barangTersedia'   => $barangTersedia,
            'anggotaKomunitas' => $anggotaKomunitas,
            'profilLengkap'    => $user->hasProfilPenjaminLengkap(),
            'bisaCatatLuar'    => $bisaCatatLuar,
            'mode'             => $mode,
        ]);
    }

    /**
     * Ajukan peminjaman (Tahap 1: diajukan). Jika profil peminjam belum punya data penjamin,
     * data yang diisi akan otomatis disimpan ke profil peminjam.
     */
    public function store(Request $request, Komunitas $komunitas)
    {
        $user = Auth::user();

        // Normalkan nomor WA pihak luar; untuk peminjam anggota, kosongkan
        $request->merge([
            'no_wa_luar' => $request->input('tipe_peminjam') === 'luar'
                ? (NomorWa::normalisasi($request->input('no_wa_luar')) ?? $request->input('no_wa_luar'))
                : null,
        ]);

        $validated = $request->validate([
            'barang_id'          => ['required', 'integer', 'exists:barang,barang_id'],
            'tipe_peminjam'      => ['required', 'in:anggota,luar'],
            'peminjam_id'        => ['nullable', 'integer', 'exists:users,user_id'],
            'nama_peminjam_luar' => ['required_if:tipe_peminjam,luar', 'nullable', 'string', 'max:255'],
            'no_wa_luar'         => ['required_if:tipe_peminjam,luar', 'nullable', 'regex:/^628\d{8,11}$/'],
            'alamat_peminjam'    => ['required', 'string', 'max:1000'],
            'tanggal_pinjam'     => ['required', 'date'],
            'estimasi_kembali'   => ['required', 'date', 'after_or_equal:tanggal_pinjam'],
            'jenis_jaminan'      => ['required', 'string', 'max:100'],
            'keterangan_jaminan' => ['required', 'string', 'max:255'],
            'foto_jaminan'       => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'barang_id.required'              => 'Pilih barang yang akan dipinjam.',
            'nama_peminjam_luar.required_if'  => 'Nama peminjam pihak luar wajib diisi.',
            'no_wa_luar.required_if'          => 'Nomor WhatsApp peminjam pihak luar wajib diisi.',
            'no_wa_luar.regex'                => 'Nomor WhatsApp peminjam pihak luar tidak valid. Contoh: 0812-3456-7890.',
            'alamat_peminjam.required'        => 'Alamat peminjam wajib diisi.',
            'tanggal_pinjam.required'         => 'Tanggal pinjam wajib diisi.',
            'estimasi_kembali.required'       => 'Estimasi tanggal kembali wajib diisi.',
            'estimasi_kembali.after_or_equal' => 'Estimasi kembali tidak boleh lebih awal dari tanggal pinjam.',
            'jenis_jaminan.required'          => 'Jenis jaminan wajib diisi.',
            'keterangan_jaminan.required'     => 'Keterangan jaminan wajib diisi.',
            'foto_jaminan.image'              => 'File foto jaminan harus berupa gambar.',
            'foto_jaminan.mimes'              => 'Format foto jaminan harus JPG, JPEG, PNG, atau WEBP.',
            'foto_jaminan.max'                => 'Ukuran foto jaminan maksimal 2 MB.',
        ]);

        $targetBarang = Barang::findOrFail($validated['barang_id']);
        if ((int) $targetBarang->komunitas_id !== (int) $komunitas->komunitas_id || $targetBarang->status_persetujuan !== 'disetujui') {
            abort(404);
        }

        $peminjamUser = null;
        $namaLuar = null;
        $noWaLuar = null;

        if ($validated['tipe_peminjam'] === 'anggota') {
            $targetPeminjamId = $validated['peminjam_id'] ?: $user->user_id;

            if (
                (int) $targetPeminjamId !== (int) $user->user_id
                && (int) $targetBarang->pemilik_id !== (int) $user->user_id
                && !$user->isAdminDi($komunitas)
            ) {
                abort(403, 'Hanya pemilik barang atau pengelola komunitas yang dapat mencatat peminjaman atas nama anggota lain.');
            }

            $keanggotaanPeminjam = KomunitasUser::with('user')
                ->where('komunitas_id', $komunitas->komunitas_id)
                ->where('user_id', $targetPeminjamId)
                ->where('status_anggota', 'aktif')
                ->whereHas('user', fn($q) => $q->where('status_akun', 'aktif'))
                ->first();

            if (!$keanggotaanPeminjam) {
                return back()->withInput()->withErrors([
                    'peminjam_id' => 'Peminjam harus merupakan rekan aktif di komunitas ini.',
                ]);
            }

            $peminjamUser = $keanggotaanPeminjam->user;

            if ((int) $peminjamUser->user_id === (int) $targetBarang->pemilik_id) {
                return back()->withInput()->withErrors([
                    'barang_id' => 'Barang milik sendiri tidak dapat dipinjam. Gunakan "Catat Peminjam" untuk mencatat peminjaman oleh orang lain.',
                ]);
            }
        } else {
            if ((int) $targetBarang->pemilik_id !== (int) $user->user_id && !$user->isAdminDi($komunitas)) {
                abort(403, 'Hanya pemilik barang atau pengelola komunitas yang dapat mencatat peminjam pihak luar.');
            }

            $namaLuar = trim($validated['nama_peminjam_luar']);
            $noWaLuar = trim($validated['no_wa_luar']);
        }

        // Pastikan foto jaminan tersedia (dari unggahan baru atau foto jaminan default profil peminjam)
        $hasUploadedFoto = $request->hasFile('foto_jaminan');
        if (!$hasUploadedFoto && (!$peminjamUser || empty($peminjamUser->foto_jaminan_default))) {
            return back()->withInput()->withErrors([
                'foto_jaminan' => 'Foto jaminan wajib diunggah atau lengkapi foto penjamin default di halaman Profil.',
            ]);
        }

        // Jika pemilik sendiri yang mencatat, keputusannya sudah jelas: langsung berstatus disetujui
        $pemilikMencatat = (int) $targetBarang->pemilik_id === (int) $user->user_id;

        $fotoJaminanPath = null;
        $copiedProfileFoto = false;

        try {
            $barangNama = DB::transaction(function () use (
                $request,
                $user,
                $komunitas,
                $validated,
                $peminjamUser,
                $namaLuar,
                $noWaLuar,
                $hasUploadedFoto,
                $pemilikMencatat,
                &$fotoJaminanPath,
                &$copiedProfileFoto
            ) {
                $barang = Barang::where('barang_id', $validated['barang_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $barang->komunitas_id !== (int) $komunitas->komunitas_id || $barang->status_persetujuan !== 'disetujui') {
                    abort(404);
                }

                if ($barang->status_barang !== 'tersedia') {
                    throw new \RuntimeException('BARANG_TIDAK_TERSEDIA');
                }

                if ($pemilikMencatat && Transaksi::where('barang_id', $barang->barang_id)
                        ->whereIn('status_transaksi', ['disetujui', 'diterima'])->exists()) {
                    throw new \RuntimeException('BARANG_TIDAK_TERSEDIA');
                }

                if ($hasUploadedFoto) {
                    $fotoJaminanPath = $request->file('foto_jaminan')->store('jaminan', 'public');
                } else {
                    $defaultPath = $peminjamUser->foto_jaminan_default;
                    if (Storage::disk('public')->exists($defaultPath)) {
                        $ext = pathinfo($defaultPath, PATHINFO_EXTENSION) ?: 'jpg';
                        $fotoJaminanPath = 'jaminan/' . Str::random(32) . '.' . $ext;
                        Storage::disk('public')->copy($defaultPath, $fotoJaminanPath);
                        $copiedProfileFoto = true;
                    } else {
                        $fotoJaminanPath = $defaultPath;
                    }
                }

                // Jika peminjam mengajukan sendiri dan profil penjamin belum lengkap, simpan otomatis ke profilnya
                if ($peminjamUser && (int) $peminjamUser->user_id === (int) $user->user_id) {
                    $profilUpdates = [];
                    if (empty($peminjamUser->alamat)) {
                        $profilUpdates['alamat'] = trim($validated['alamat_peminjam']);
                    }
                    if (empty($peminjamUser->jenis_jaminan_default)) {
                        $profilUpdates['jenis_jaminan_default'] = trim($validated['jenis_jaminan']);
                    }
                    if (empty($peminjamUser->keterangan_jaminan_default)) {
                        $profilUpdates['keterangan_jaminan_default'] = trim($validated['keterangan_jaminan']);
                    }
                    if (empty($peminjamUser->foto_jaminan_default) && $hasUploadedFoto) {
                        $ext = pathinfo($fotoJaminanPath, PATHINFO_EXTENSION) ?: 'jpg';
                        $defaultSavePath = 'jaminan_default/' . Str::random(32) . '.' . $ext;
                        Storage::disk('public')->copy($fotoJaminanPath, $defaultSavePath);
                        $profilUpdates['foto_jaminan_default'] = $defaultSavePath;
                    }
                    if (!empty($profilUpdates)) {
                        $peminjamUser->update($profilUpdates);
                    }
                }

                Transaksi::create([
                    'barang_id'          => $barang->barang_id,
                    'peminjam_id'        => $peminjamUser?->user_id,
                    'nama_peminjam_luar' => $namaLuar,
                    'no_wa_luar'         => $noWaLuar,
                    'alamat_peminjam'    => trim($validated['alamat_peminjam']),
                    'jenis_jaminan'      => trim($validated['jenis_jaminan']),
                    'keterangan_jaminan' => trim($validated['keterangan_jaminan']),
                    'foto_jaminan'       => $fotoJaminanPath,
                    'status_jaminan'     => 'ditahan',
                    'tanggal_pinjam'     => $validated['tanggal_pinjam'],
                    'estimasi_kembali'   => $validated['estimasi_kembali'],
                    'tanggal_kembali'    => null,
                    'status_transaksi'   => $pemilikMencatat ? 'disetujui' : 'diajukan',
                ]);

                return $barang->nama_barang;
            });
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'BARANG_TIDAK_TERSEDIA') {
                return back()->withInput()->withErrors([
                    'barang_id' => 'Barang ini sedang dipinjam dan belum tersedia.',
                ]);
            }

            if ($fotoJaminanPath && ($hasUploadedFoto || $copiedProfileFoto) && Storage::disk('public')->exists($fotoJaminanPath)) {
                Storage::disk('public')->delete($fotoJaminanPath);
            }
            throw $e;
        } catch (Throwable $e) {
            if ($fotoJaminanPath && ($hasUploadedFoto || $copiedProfileFoto) && Storage::disk('public')->exists($fotoJaminanPath)) {
                Storage::disk('public')->delete($fotoJaminanPath);
            }
            throw $e;
        }

        $pesan = $pemilikMencatat
            ? 'Peminjaman "' . $barangNama . '" dicatat dan langsung disetujui. Konfirmasi penerimaan barang setelah serah terima dilakukan.'
            : 'Pengajuan peminjaman "' . $barangNama . '" berhasil dikirim. Menunggu persetujuan pemilik barang.';

        return redirect()->route('transaksi.index', $komunitas)->with('success', $pesan);
    }

    /**
     * Tahap 2: Pemilik barang menyetujui pengajuan peminjaman (diajukan -> disetujui).
     */
    public function setujui(Komunitas $komunitas, Transaksi $transaksi)
    {
        $barang = $this->resolveBarangTransaksi($komunitas, $transaksi);

        if ((int) $barang->pemilik_id !== (int) Auth::id()) {
            abort(403, 'Hanya pemilik barang yang dapat menyetujui pengajuan ini.');
        }

        if ($transaksi->status_transaksi !== 'diajukan') {
            return back()->withErrors(['msg' => 'Pengajuan ini tidak berada pada tahap menunggu persetujuan.']);
        }

        if ($barang->status_barang !== 'tersedia') {
            return back()->withErrors(['msg' => 'Barang sedang dipinjam oleh transaksi lain.']);
        }

        $adaBerjalan = Transaksi::where('barang_id', $barang->barang_id)
            ->where('transaksi_id', '!=', $transaksi->transaksi_id)
            ->whereIn('status_transaksi', ['disetujui', 'diterima'])
            ->exists();

        if ($adaBerjalan) {
            return back()->withErrors(['msg' => 'Masih ada peminjaman lain yang disetujui atau sedang berjalan untuk barang ini. Selesaikan atau tolak dulu sebelum menyetujui pengajuan lain.']);
        }

        $transaksi->update(['status_transaksi' => 'disetujui']);

        return back()->with('success', 'Pengajuan peminjaman "' . $barang->nama_barang . '" disetujui. Menunggu konfirmasi serah terima.');
    }

    /**
     * Pemilik barang menolak pengajuan peminjaman (diajukan/disetujui -> ditolak).
     */
    public function tolak(Komunitas $komunitas, Transaksi $transaksi)
    {
        $barang = $this->resolveBarangTransaksi($komunitas, $transaksi);

        if ((int) $barang->pemilik_id !== (int) Auth::id()) {
            abort(403, 'Hanya pemilik barang yang dapat menolak pengajuan ini.');
        }

        if (!in_array($transaksi->status_transaksi, ['diajukan', 'disetujui'], true)) {
            return back()->withErrors(['msg' => 'Transaksi yang sudah berjalan atau selesai tidak dapat ditolak.']);
        }

        $transaksi->update(['status_transaksi' => 'ditolak']);

        return back()->with('success', 'Pengajuan peminjaman "' . $barang->nama_barang . '" ditolak.');
    }

    /**
     * Tahap 3: Peminjam mengonfirmasi barang sudah diterima (disetujui -> diterima),
     * mengubah status_barang menjadi 'dipinjam' dan status_jaminan = 'ditahan'.
     */
    public function terima(Komunitas $komunitas, Transaksi $transaksi)
    {
        $barang = $this->resolveBarangTransaksi($komunitas, $transaksi);
        $userId = (int) Auth::id();

        $bolehKonfirmasi = $transaksi->peminjam_id
            ? ((int) $transaksi->peminjam_id === $userId)
            : ((int) $barang->pemilik_id === $userId);

        if (!$bolehKonfirmasi) {
            abort(403, 'Hanya peminjam terkait yang dapat mengonfirmasi penerimaan barang.');
        }

        if ($transaksi->status_transaksi !== 'disetujui') {
            return back()->withErrors(['msg' => 'Pengajuan harus berstatus disetujui sebelum konfirmasi diterima.']);
        }

        $berhasil = DB::transaction(function () use ($barang, $transaksi) {
            $lockedBarang = Barang::where('barang_id', $barang->barang_id)->lockForUpdate()->firstOrFail();

            if ($lockedBarang->status_barang !== 'tersedia') {
                return false;
            }

            $transaksi->update([
                'status_transaksi' => 'diterima',
                'status_jaminan'   => 'ditahan',
            ]);

            $lockedBarang->update(['status_barang' => 'dipinjam']);

            return true;
        });

        if (!$berhasil) {
            return back()->withErrors(['msg' => 'Barang ini saat ini sudah berstatus dipinjam oleh transaksi lain.']);
        }

        return back()->with('success', 'Penerimaan barang "' . $barang->nama_barang . '" dikonfirmasi. Status barang kini dipinjam dan jaminan ditahan.');
    }

    /**
     * Tahap 4: Pemilik barang mengonfirmasi barang & jaminan telah kembali (diterima -> dikembalikan).
     */
    public function kembalikan(Komunitas $komunitas, Transaksi $transaksi)
    {
        $barang = $this->resolveBarangTransaksi($komunitas, $transaksi);

        if ((int) $barang->pemilik_id !== (int) Auth::id()) {
            abort(403, 'Hanya pemilik barang yang dapat mengonfirmasi pengembalian barang dan jaminan.');
        }

        if ($transaksi->status_transaksi !== 'diterima') {
            return back()->withErrors(['msg' => 'Barang belum berstatus diterima oleh peminjam.']);
        }

        DB::transaction(function () use ($barang, $transaksi) {
            $lockedBarang = Barang::where('barang_id', $barang->barang_id)->lockForUpdate()->firstOrFail();

            $transaksi->update([
                'status_transaksi' => 'dikembalikan',
                'tanggal_kembali'  => now()->toDateString(),
                'status_jaminan'   => 'dikembalikan',
            ]);

            $lockedBarang->update(['status_barang' => 'tersedia']);
        });

        return back()->with('success', 'Pengembalian "' . $barang->nama_barang . '" selesai. Jaminan dikembalikan dan barang kembali tersedia.');
    }

    private function resolveBarangTransaksi(Komunitas $komunitas, Transaksi $transaksi): Barang
    {
        $transaksi->loadMissing('barang');

        if (!$transaksi->barang || (int) $transaksi->barang->komunitas_id !== (int) $komunitas->komunitas_id) {
            abort(404);
        }

        return $transaksi->barang;
    }
}
