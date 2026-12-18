<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Komunitas;
use App\Models\Transaksi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class BarangController extends Controller
{
    /**
     * Tampilkan katalog barang yang sudah disetujui pada komunitas terkait.
     */
    public function index(Request $request, Komunitas $komunitas)
    {
        return redirect()->route('komunitas.show', array_merge([$komunitas], $request->only(['q', 'status', 'milik_saya'])));
    }

    /**
     * Halaman "Barang Saya": semua barang milik pengguna di komunitas ini (apa pun statusnya),
     * terpisah dari katalog umum. Di sini pemilik memantau persetujuan, peminjaman, dan mengelola barangnya.
     */
    public function saya(Request $request, Komunitas $komunitas)
    {
        $user = Auth::user();
        $filter = (string) $request->query('status', '');

        $semua = Barang::with(['transaksiAktif.peminjam'])
            ->withCount(['transaksi as pengajuan_masuk_count' => fn($q) => $q->where('status_transaksi', 'diajukan')])
            ->where('komunitas_id', $komunitas->komunitas_id)
            ->where('pemilik_id', $user->user_id)
            ->latest('barang_id')
            ->get();

        $hitung = [
            'semua'     => $semua->count(),
            'pending'   => $semua->where('status_persetujuan', 'pending')->count(),
            'disetujui' => $semua->where('status_persetujuan', 'disetujui')->count(),
            'ditolak'   => $semua->where('status_persetujuan', 'ditolak')->count(),
            'dipinjam'  => $semua->where('status_persetujuan', 'disetujui')->where('status_barang', 'dipinjam')->count(),
        ];

        $barangList = match ($filter) {
            'pending', 'disetujui', 'ditolak' => $semua->where('status_persetujuan', $filter)->values(),
            'dipinjam'                        => $semua->where('status_persetujuan', 'disetujui')->where('status_barang', 'dipinjam')->values(),
            default                           => $semua,
        };

        $pengajuanMasuk = (int) $semua->where('status_persetujuan', 'disetujui')->sum('pengajuan_masuk_count');

        return view('barang.saya', [
            'komunitas'      => $komunitas,
            'user'           => $user,
            'isPengurus'     => $user->isAdminDi($komunitas),
            'filter'         => $filter,
            'hitung'         => $hitung,
            'barangList'     => $barangList,
            'pengajuanMasuk' => $pengajuanMasuk,
        ]);
    }

    /**
     * Tampilkan form tambah barang baru di dalam komunitas.
     */
    public function create(Komunitas $komunitas)
    {
        return view('barang.create', [
            'komunitas'  => $komunitas,
            'isPengurus' => Auth::user()->isAdminDi($komunitas),
        ]);
    }

    /**
     * Simpan barang baru: langsung disetujui jika pengurus, atau pending jika anggota biasa.
     */
    public function store(Request $request, Komunitas $komunitas)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'nama_barang' => ['required', 'string', 'max:255'],
            'deskripsi'   => ['nullable', 'string', 'max:1000'],
            'foto_barang' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'foto_barang.required' => 'Foto barang wajib diunggah sebagai bukti kondisi fisik.',
            'foto_barang.image'    => 'File foto barang harus berupa gambar.',
            'foto_barang.mimes'    => 'Format foto barang harus JPG, JPEG, PNG, atau WEBP.',
            'foto_barang.max'      => 'Ukuran foto barang maksimal 2 MB.',
        ]);

        $path = $request->file('foto_barang')->store('barang', 'public');
        $isPengurus = $user->isAdminDi($komunitas);

        Barang::create([
            'pemilik_id'         => $user->user_id,
            'komunitas_id'       => $komunitas->komunitas_id,
            'nama_barang'        => $validated['nama_barang'],
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'foto_barang'        => $path,
            'status_barang'      => 'tersedia',
            'status_persetujuan' => $isPengurus ? 'disetujui' : 'pending',
        ]);

        $pesan = $isPengurus
            ? 'Barang "' . $validated['nama_barang'] . '" berhasil ditambahkan ke katalog.'
            : 'Barang "' . $validated['nama_barang'] . '" berhasil diajukan dan menunggu persetujuan pengelola komunitas.';

        return redirect()->route('barang.saya', $komunitas)->with('success', $pesan);
    }

    /**
     * Tampilkan detail barang dan riwayat peminjamannya.
     */
    public function show(Komunitas $komunitas, Barang $barang)
    {
        $this->pastikanMilikKomunitas($komunitas, $barang);

        $user = Auth::user();
        $keanggotaan = $user->keanggotaanDi($komunitas);

        if (
            $barang->status_persetujuan !== 'disetujui'
            && (int) $barang->pemilik_id !== (int) $user->user_id
            && !$user->isAdminDi($komunitas)
        ) {
            abort(404);
        }

        $barang->load([
            'pemilik',
            'transaksiAktif.peminjam',
            'transaksi' => fn($q) => $q->with('peminjam')->latest('transaksi_id'),
        ]);

        return view('barang.show', compact('komunitas', 'barang', 'user', 'keanggotaan'));
    }

    /**
     * Tampilkan form edit barang milik sendiri.
     */
    public function edit(Komunitas $komunitas, Barang $barang)
    {
        $this->pastikanPemilik($komunitas, $barang);

        return view('barang.edit', compact('komunitas', 'barang'));
    }

    /**
     * Perbarui data barang milik sendiri; jika sebelumnya ditolak, diajukan ulang ke pending.
     */
    public function update(Request $request, Komunitas $komunitas, Barang $barang)
    {
        $this->pastikanPemilik($komunitas, $barang);

        $validated = $request->validate([
            'nama_barang' => ['required', 'string', 'max:255'],
            'deskripsi'   => ['nullable', 'string', 'max:1000'],
            'foto_barang' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nama_barang.required' => 'Nama barang wajib diisi.',
            'foto_barang.image'    => 'File foto barang harus berupa gambar.',
            'foto_barang.mimes'    => 'Format foto barang harus JPG, JPEG, PNG, atau WEBP.',
            'foto_barang.max'      => 'Ukuran foto barang maksimal 2 MB.',
        ]);

        $fotoPath = $barang->foto_barang;

        if ($request->hasFile('foto_barang')) {
            $newPath = $request->file('foto_barang')->store('barang', 'public');
            if ($fotoPath && Storage::disk('public')->exists($fotoPath)) {
                Storage::disk('public')->delete($fotoPath);
            }
            $fotoPath = $newPath;
        }

        $statusPersetujuan = $barang->status_persetujuan;
        $catatanAdmin = $barang->catatan_admin;
        if ($statusPersetujuan === 'ditolak') {
            $statusPersetujuan = Auth::user()->isAdminDi($komunitas) ? 'disetujui' : 'pending';
            $catatanAdmin = null;
        }

        $barang->update([
            'nama_barang'        => $validated['nama_barang'],
            'deskripsi'          => $validated['deskripsi'] ?? null,
            'foto_barang'        => $fotoPath,
            'status_persetujuan' => $statusPersetujuan,
            'catatan_admin'      => $catatanAdmin,
        ]);

        return redirect()->route('barang.saya', $komunitas)
            ->with('success', 'Data barang "' . $barang->nama_barang . '" berhasil diperbarui.');
    }

    /**
     * Hapus barang milik sendiri jika tidak sedang dipinjam atau memiliki transaksi berjalan.
     */
    public function destroy(Komunitas $komunitas, Barang $barang)
    {
        $this->pastikanPemilik($komunitas, $barang);

        if ($barang->status_barang === 'dipinjam' || $barang->transaksiAktif()->exists()) {
            return back()->withErrors([
                'msg' => 'Barang yang sedang dipinjam atau memiliki pengajuan aktif tidak dapat dihapus.',
            ]);
        }

        if ($barang->foto_barang && Storage::disk('public')->exists($barang->foto_barang)) {
            Storage::disk('public')->delete($barang->foto_barang);
        }

        $nama = $barang->nama_barang;
        $barang->delete();

        return redirect()->route('barang.saya', $komunitas)
            ->with('success', 'Barang "' . $nama . '" berhasil dihapus dari katalog.');
    }

    private function pastikanMilikKomunitas(Komunitas $komunitas, Barang $barang): void
    {
        if ((int) $barang->komunitas_id !== (int) $komunitas->komunitas_id) {
            abort(404);
        }
    }

    private function pastikanPemilik(Komunitas $komunitas, Barang $barang): void
    {
        $this->pastikanMilikKomunitas($komunitas, $barang);

        if ((int) $barang->pemilik_id !== (int) Auth::id()) {
            abort(403, 'Anda hanya dapat mengubah atau menghapus barang milik sendiri.');
        }
    }
}
