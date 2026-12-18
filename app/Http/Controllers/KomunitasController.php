<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Komunitas;
use App\Models\KomunitasUser;
use App\Models\LaporanKomunitas;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class KomunitasController extends Controller
{
    /**
     * Halaman Beranda: daftar komunitas diikuti, pencarian komunitas publik,
     * form Buat Komunitas, dan Gabung via Kode Undangan.
     */
    public function beranda(Request $request)
    {
        $user = Auth::user();
        $search = trim((string) $request->query('q', ''));

        $komunitasList = $user->komunitasAktif()
            ->withCount(['anggotaAktif', 'barangDisetujui'])
            ->orderByPivot('created_at', 'desc')
            ->get();

        $komunitasPending = $user->komunitasPending()
            ->withCount('anggotaAktif')
            ->orderByPivot('created_at', 'desc')
            ->get();

        $publikQuery = Komunitas::withCount('anggotaAktif')
            ->where('visibilitas', 'publik');

        if ($search !== '') {
            $publikQuery->where(function ($q) use ($search) {
                $q->where('nama_komunitas', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        $komunitasPublik = $publikQuery->latest('komunitas_id')->limit(12)->get();

        $statusKeanggotaan = $user->keanggotaan()
            ->pluck('status_anggota', 'komunitas_id')
            ->all();

        return view('beranda', compact(
            'user',
            'komunitasList',
            'komunitasPending',
            'komunitasPublik',
            'statusKeanggotaan',
            'search'
        ));
    }

    /**
     * Buat komunitas baru (publik/privat) dan tetapkan pembuat sebagai pengurus aktif.
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'nama_komunitas' => ['required', 'string', 'max:255'],
            'deskripsi'      => ['nullable', 'string', 'max:1000'],
            'visibilitas'    => ['required', 'in:publik,privat'],
        ]);

        $komunitas = DB::transaction(function () use ($user, $validated) {
            do {
                $kode = 'CT-' . strtoupper(Str::random(6));
            } while (Komunitas::where('kode_undangan', $kode)->exists());

            $komunitas = Komunitas::create([
                'pembuat_id'     => $user->user_id,
                'nama_komunitas' => $validated['nama_komunitas'],
                'kode_undangan'  => $kode,
                'deskripsi'      => $validated['deskripsi'] ?? null,
                'visibilitas'    => $validated['visibilitas'],
            ]);

            KomunitasUser::create([
                'komunitas_id'         => $komunitas->komunitas_id,
                'user_id'              => $user->user_id,
                'role'                 => 'admin',
                'status_anggota'       => 'aktif',
                'status_tawaran_admin' => 'none',
            ]);

            return $komunitas;
        });

        return redirect()->route('komunitas.show', $komunitas)
            ->with('success', 'Komunitas "' . $komunitas->nama_komunitas . '" berhasil dibuat! Kode undangan: ' . $komunitas->kode_undangan);
    }

    /**
     * Ajukan bergabung ke komunitas publik (status awal pending).
     */
    public function ajukanGabung(Komunitas $komunitas)
    {
        if ($komunitas->visibilitas !== 'publik') {
            return back()->withErrors([
                'msg' => 'Komunitas ini bersifat privat. Silakan gunakan kode undangan untuk mengajukan bergabung.',
            ]);
        }

        return $this->prosesPengajuanGabung($komunitas, Auth::user());
    }

    /**
     * Ajukan bergabung via kode undangan (status awal pending).
     */
    public function join(Request $request)
    {
        $request->merge([
            'kode_undangan' => strtoupper(trim((string) $request->kode_undangan)),
        ]);

        $validated = $request->validate([
            'kode_undangan' => ['required', 'string', 'exists:komunitas,kode_undangan'],
        ], [
            'kode_undangan.exists' => 'Kode undangan tidak ditemukan. Pastikan kode undangan sudah benar.',
        ]);

        $komunitas = Komunitas::where('kode_undangan', $validated['kode_undangan'])->firstOrFail();

        return $this->prosesPengajuanGabung($komunitas, Auth::user());
    }

    private function prosesPengajuanGabung(Komunitas $komunitas, User $user)
    {
        $existing = KomunitasUser::where('komunitas_id', $komunitas->komunitas_id)
            ->where('user_id', $user->user_id)
            ->first();

        if ($existing) {
            if ($existing->status_anggota === 'aktif') {
                return back()->withErrors([
                    'kode_undangan' => 'Anda sudah tergabung di komunitas "' . $komunitas->nama_komunitas . '".',
                ]);
            }

            if ($existing->status_anggota === 'pending') {
                return back()->withErrors([
                    'kode_undangan' => 'Pengajuan bergabung Anda ke "' . $komunitas->nama_komunitas . '" sedang menunggu persetujuan pengelola.',
                ]);
            }

            if ($existing->status_anggota === 'dikeluarkan') {
                return back()->withErrors([
                    'kode_undangan' => 'Maaf, keanggotaan Anda di komunitas ini telah dinonaktifkan oleh pengelola.',
                ]);
            }

            // Jika sebelumnya ditolak, izinkan mengajukan ulang
            $existing->update([
                'role'                 => 'anggota',
                'status_anggota'       => 'pending',
                'status_tawaran_admin' => 'none',
            ]);
        } else {
            KomunitasUser::create([
                'komunitas_id'         => $komunitas->komunitas_id,
                'user_id'              => $user->user_id,
                'role'                 => 'anggota',
                'status_anggota'       => 'pending',
                'status_tawaran_admin' => 'none',
            ]);
        }

        return redirect()->route('beranda')
            ->with('success', 'Permintaan bergabung ke komunitas "' . $komunitas->nama_komunitas . '" telah dikirim. Menunggu persetujuan pengelola.');
    }

    /**
     * Ruang Komunitas: katalog barang disetujui, status pengajuan barang pribadi, dan laporan masalah.
     */
    public function show(Request $request, Komunitas $komunitas)
    {
        $user = Auth::user();
        $keanggotaan = $user->keanggotaanDi($komunitas);
        $filters = $request->only(['q', 'status', 'milik_saya']);

        $barangKomunitas = Barang::untukKatalog($komunitas->komunitas_id, $filters, $user->user_id)->get();

        // Ringkasan saja; daftar lengkap barang milik pengguna ada di halaman "Barang Saya"
        $ringkasanBarangSaya = Barang::where('komunitas_id', $komunitas->komunitas_id)
            ->where('pemilik_id', $user->user_id)
            ->selectRaw('status_persetujuan, COUNT(*) AS total')
            ->groupBy('status_persetujuan')
            ->pluck('total', 'status_persetujuan');

        $anggotaKomunitas = $komunitas->anggotaAktif()
            ->orderBy('users.nama_lengkap')
            ->get();

        $semuaBarangDisetujui = $komunitas->barangDisetujui()
            ->orderBy('nama_barang')
            ->get();

        $laporanSaya = LaporanKomunitas::with(['barang', 'terlapor'])
            ->where('komunitas_id', $komunitas->komunitas_id)
            ->where('pelapor_id', $user->user_id)
            ->latest('laporan_id')
            ->get();

        return view('komunitas.show', compact(
            'user',
            'komunitas',
            'keanggotaan',
            'barangKomunitas',
            'ringkasanBarangSaya',
            'anggotaKomunitas',
            'semuaBarangDisetujui',
            'laporanSaya',
            'filters'
        ));
    }

    /**
     * Dashboard Kelola Komunitas: pengaturan visibilitas, permintaan gabung, anggota,
     * persetujuan barang baru, pemantauan 4 tahap pergerakan barang, dan laporan masuk.
     */
    public function kelola(Komunitas $komunitas)
    {
        $user = Auth::user();

        $stats = [
            'total_anggota'         => $komunitas->keanggotaan()->where('status_anggota', 'aktif')->count(),
            'permintaan_pending'    => $komunitas->keanggotaan()->where('status_anggota', 'pending')->count(),
            'total_barang'          => $komunitas->barangDisetujui()->count(),
            'barang_pending'        => $komunitas->barang()->where('status_persetujuan', 'pending')->count(),
            'barang_dipinjam'       => $komunitas->barangDisetujui()->where('status_barang', 'dipinjam')->count(),
            'transaksi_berlangsung' => Transaksi::whereHas('barang', fn($q) => $q->where('komunitas_id', $komunitas->komunitas_id))
                                                ->whereIn('status_transaksi', ['diajukan', 'disetujui', 'diterima'])
                                                ->count(),
            'laporan_baru'          => $komunitas->laporan()->whereIn('status_laporan', ['baru', 'ditinjau'])->count(),
        ];

        $permintaanList = $komunitas->keanggotaan()
            ->with('user')
            ->where('status_anggota', 'pending')
            ->latest('id')
            ->get();

        $anggotaList = $komunitas->keanggotaan()
            ->with('user')
            ->where('status_anggota', 'aktif')
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 ELSE 1 END")
            ->latest('id')
            ->get();

        $barangPendingList = $komunitas->barang()
            ->with('pemilik')
            ->where('status_persetujuan', 'pending')
            ->latest('barang_id')
            ->get();

        $barangList = $komunitas->barang()
            ->with('pemilik')
            ->where('status_persetujuan', '!=', 'pending')
            ->latest('barang_id')
            ->get();

        $transaksiList = Transaksi::with(['barang.pemilik', 'peminjam'])
            ->whereHas('barang', fn($q) => $q->where('komunitas_id', $komunitas->komunitas_id))
            ->latest('transaksi_id')
            ->get();

        $laporanList = $komunitas->laporan()
            ->with(['pelapor', 'barang', 'terlapor'])
            ->latest('laporan_id')
            ->get();

        return view('komunitas.kelola', compact(
            'user',
            'komunitas',
            'stats',
            'permintaanList',
            'anggotaList',
            'barangPendingList',
            'barangList',
            'transaksiList',
            'laporanList'
        ));
    }

    /**
     * Perbarui visibilitas komunitas (publik / privat).
     */
    public function updateVisibilitas(Request $request, Komunitas $komunitas)
    {
        $validated = $request->validate([
            'visibilitas' => ['required', 'in:publik,privat'],
        ]);

        $komunitas->update(['visibilitas' => $validated['visibilitas']]);

        return back()->with('success', 'Visibilitas komunitas diperbarui menjadi ' . $validated['visibilitas'] . '.');
    }

    /**
     * Terima permintaan bergabung anggota (pending -> aktif).
     */
    public function terimaPermintaan(Komunitas $komunitas, User $member)
    {
        $pivot = KomunitasUser::where('komunitas_id', $komunitas->komunitas_id)
            ->where('user_id', $member->user_id)
            ->where('status_anggota', 'pending')
            ->first();

        if (!$pivot) {
            return back()->withErrors(['msg' => 'Permintaan bergabung tidak ditemukan atau sudah diproses.']);
        }

        $pivot->update(['status_anggota' => 'aktif']);

        return back()->with('success', $member->nama_lengkap . ' kini resmi bergabung di komunitas.');
    }

    /**
     * Tolak permintaan bergabung anggota (pending -> ditolak).
     */
    public function tolakPermintaan(Komunitas $komunitas, User $member)
    {
        $pivot = KomunitasUser::where('komunitas_id', $komunitas->komunitas_id)
            ->where('user_id', $member->user_id)
            ->where('status_anggota', 'pending')
            ->first();

        if (!$pivot) {
            return back()->withErrors(['msg' => 'Permintaan bergabung tidak ditemukan atau sudah diproses.']);
        }

        $pivot->update(['status_anggota' => 'ditolak']);

        return back()->with('success', 'Permintaan bergabung dari ' . $member->nama_lengkap . ' ditolak.');
    }

    /**
     * Pengurus mengirim tawaran pengurus ke anggota aktif lain.
     */
    public function kirimTawaran(Komunitas $komunitas, User $member)
    {
        $pivot = KomunitasUser::where('komunitas_id', $komunitas->komunitas_id)
            ->where('user_id', $member->user_id)
            ->where('status_anggota', 'aktif')
            ->first();

        if (!$pivot) {
            return back()->withErrors(['msg' => 'Rekan tersebut bukan anggota aktif di komunitas ini.']);
        }

        if ($pivot->role === 'admin') {
            return back()->withErrors(['msg' => $member->nama_lengkap . ' sudah menjadi pengurus komunitas.']);
        }

        $pivot->update(['status_tawaran_admin' => 'pending']);

        return back()->with('success', 'Undangan pengurus berhasil dikirim ke ' . $member->nama_lengkap . '.');
    }

    /**
     * Anggota menerima tawaran pengurus.
     */
    public function terimaTawaran(Komunitas $komunitas)
    {
        $pivot = Auth::user()->keanggotaanDi($komunitas);

        if (!$pivot || $pivot->status_anggota !== 'aktif' || $pivot->status_tawaran_admin !== 'pending') {
            return back()->withErrors(['msg' => 'Tidak ada undangan pengurus yang menunggu konfirmasi.']);
        }

        $pivot->update([
            'role'                 => 'admin',
            'status_tawaran_admin' => 'none',
        ]);

        return redirect()->route('komunitas.show', $komunitas)
            ->with('success', 'Undangan diterima! Menu Kelola Komunitas sekarang aktif untuk Anda.');
    }

    /**
     * Anggota menolak tawaran pengurus.
     */
    public function tolakTawaran(Komunitas $komunitas)
    {
        $pivot = Auth::user()->keanggotaanDi($komunitas);

        if (!$pivot || $pivot->status_anggota !== 'aktif' || $pivot->status_tawaran_admin !== 'pending') {
            return back()->withErrors(['msg' => 'Tidak ada undangan pengurus yang menunggu konfirmasi.']);
        }

        $pivot->update(['status_tawaran_admin' => 'none']);

        return redirect()->route('komunitas.show', $komunitas)
            ->with('success', 'Undangan pengurus telah ditolak.');
    }

    /**
     * Pengurus mengeluarkan anggota bermasalah dari komunitas.
     */
    public function keluarkanAnggota(Komunitas $komunitas, User $member)
    {
        if ((int) $member->user_id === (int) $komunitas->pembuat_id) {
            return back()->withErrors(['msg' => 'Pendiri komunitas tidak dapat dikeluarkan.']);
        }

        if ((int) $member->user_id === (int) Auth::id()) {
            return back()->withErrors(['msg' => 'Anda tidak dapat mengeluarkan diri sendiri.']);
        }

        $pivot = KomunitasUser::where('komunitas_id', $komunitas->komunitas_id)
            ->where('user_id', $member->user_id)
            ->where('status_anggota', 'aktif')
            ->first();

        if (!$pivot) {
            return back()->withErrors(['msg' => 'Rekan tersebut tidak ditemukan sebagai anggota aktif.']);
        }

        $pivot->update([
            'status_anggota'       => 'dikeluarkan',
            'role'                 => 'anggota',
            'status_tawaran_admin' => 'none',
        ]);

        return back()->with('success', $member->nama_lengkap . ' telah dikeluarkan dari komunitas.');
    }

    /**
     * Setujui barang baru dari anggota agar tampil di katalog komunitas.
     */
    public function setujuiBarang(Komunitas $komunitas, Barang $barang)
    {
        if ((int) $barang->komunitas_id !== (int) $komunitas->komunitas_id) {
            abort(404);
        }

        $barang->update([
            'status_persetujuan' => 'disetujui',
            'catatan_admin'      => null,
        ]);

        return back()->with('success', 'Barang "' . $barang->nama_barang . '" disetujui dan kini tampil di katalog.');
    }

    /**
     * Tolak barang baru dari anggota dengan catatan opsional.
     */
    public function tolakBarang(Request $request, Komunitas $komunitas, Barang $barang)
    {
        if ((int) $barang->komunitas_id !== (int) $komunitas->komunitas_id) {
            abort(404);
        }

        $validated = $request->validate([
            'catatan_admin' => ['nullable', 'string', 'max:255'],
        ]);

        $barang->update([
            'status_persetujuan' => 'ditolak',
            'catatan_admin'      => $validated['catatan_admin'] ?? 'Ditolak oleh pengelola komunitas.',
        ]);

        return back()->with('success', 'Pengajuan barang "' . $barang->nama_barang . '" ditolak.');
    }

    /**
     * Pengurus menghapus barang bermasalah di komunitas jika tidak sedang dipinjam.
     */
    public function hapusBarangPengurus(Komunitas $komunitas, Barang $barang)
    {
        if ((int) $barang->komunitas_id !== (int) $komunitas->komunitas_id) {
            abort(404);
        }

        if ($barang->status_barang === 'dipinjam' || $barang->transaksiAktif()->exists()) {
            return back()->withErrors(['msg' => 'Barang yang sedang dipinjam atau memiliki transaksi berjalan tidak dapat dihapus.']);
        }

        if ($barang->foto_barang && Storage::disk('public')->exists($barang->foto_barang)) {
            Storage::disk('public')->delete($barang->foto_barang);
        }

        $nama = $barang->nama_barang;
        $barang->delete();

        return back()->with('success', 'Barang "' . $nama . '" telah dihapus dari katalog komunitas.');
    }
}
