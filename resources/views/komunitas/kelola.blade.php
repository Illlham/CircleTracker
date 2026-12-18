@extends('layouts.app')
@section('title', 'Kelola ' . $komunitas->nama_komunitas)

@section('content')
<div class="mb-4">
    <a href="{{ route('komunitas.show', $komunitas) }}" class="inline-flex items-center gap-1 text-xs sm:text-sm text-slate-500 hover:text-indigo-600">
        ← Kembali ke Katalog Komunitas
    </a>
</div>

<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Kelola Komunitas</h1>
        <p class="text-sm text-slate-500 mt-0.5">
            {{ $komunitas->nama_komunitas }} · Kode Undangan:
            <span class="font-mono font-bold text-indigo-700 bg-indigo-50 px-2.5 py-0.5 rounded-lg">
                {{ $komunitas->kode_undangan }}
            </span>
        </p>
    </div>

    <!-- Pengaturan Visibilitas Komunitas -->
    <form action="{{ route('komunitas.visibilitas.update', $komunitas) }}" method="POST" class="flex items-center gap-2 bg-white p-2 rounded-xl border border-slate-200 shadow-sm">
        @csrf
        @method('PATCH')
        <label for="visibilitas" class="text-xs font-medium text-slate-600 pl-2">Visibilitas:</label>
        <select id="visibilitas" name="visibilitas" class="text-xs font-semibold text-slate-800 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5">
            <option value="publik" {{ $komunitas->visibilitas === 'publik' ? 'selected' : '' }}>Publik</option>
            <option value="privat" {{ $komunitas->visibilitas === 'privat' ? 'selected' : '' }}>Privat</option>
        </select>
        <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg transition">
            Simpan
        </button>
    </form>
</div>

<!-- Ringkasan Statistik -->
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm">
        <p class="text-[11px] text-slate-500">Anggota Aktif</p>
        <p class="text-xl font-bold text-slate-800 mt-0.5">{{ $stats['total_anggota'] }}</p>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm">
        <p class="text-[11px] text-slate-500">Permintaan Masuk</p>
        <p class="text-xl font-bold text-amber-600 mt-0.5">{{ $stats['permintaan_pending'] }}</p>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm">
        <p class="text-[11px] text-slate-500">Barang Pending</p>
        <p class="text-xl font-bold text-indigo-600 mt-0.5">{{ $stats['barang_pending'] }}</p>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm">
        <p class="text-[11px] text-slate-500">Total Katalog</p>
        <p class="text-xl font-bold text-slate-800 mt-0.5">{{ $stats['total_barang'] }}</p>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm">
        <p class="text-[11px] text-slate-500">Sedang Dipinjam</p>
        <p class="text-xl font-bold text-emerald-600 mt-0.5">{{ $stats['barang_dipinjam'] }}</p>
    </div>
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm">
        <p class="text-[11px] text-slate-500">Laporan Terbuka</p>
        <p class="text-xl font-bold text-rose-600 mt-0.5">{{ $stats['laporan_baru'] }}</p>
    </div>
</div>

<!-- Navigasi Tab Mobile-First -->
<div class="flex items-center gap-2 overflow-x-auto pb-2 mb-5 text-xs">
    <button type="button" onclick="switchKelolaTab('tab_permintaan', this)"
            class="kelola-tab shrink-0 px-3.5 py-2 rounded-xl font-semibold bg-indigo-600 text-white transition">
        Permintaan Bergabung ({{ $permintaanList->count() }})
    </button>
    <button type="button" onclick="switchKelolaTab('tab_anggota', this)"
            class="kelola-tab shrink-0 px-3.5 py-2 rounded-xl font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition">
        Daftar Anggota ({{ $anggotaList->count() }})
    </button>
    <button type="button" onclick="switchKelolaTab('tab_barang', this)"
            class="kelola-tab shrink-0 px-3.5 py-2 rounded-xl font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition">
        Persetujuan Barang ({{ $barangPendingList->count() }})
    </button>
    <button type="button" onclick="switchKelolaTab('tab_pergerakan', this)"
            class="kelola-tab shrink-0 px-3.5 py-2 rounded-xl font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition">
        Pemantauan Pergerakan ({{ $transaksiList->count() }})
    </button>
    <button type="button" onclick="switchKelolaTab('tab_laporan', this)"
            class="kelola-tab shrink-0 px-3.5 py-2 rounded-xl font-semibold bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 transition">
        Laporan Masalah ({{ $laporanList->count() }})
    </button>
</div>

<!-- Tab 1: Permintaan Bergabung -->
<section id="tab_permintaan" class="kelola-panel bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
    <div>
        <h2 class="text-base font-bold text-slate-800">Permintaan Bergabung</h2>
        <p class="text-xs text-slate-500">Setujui atau tolak pengajuan masuk dari calon peserta komunitas.</p>
    </div>

    @if($permintaanList->isEmpty())
        <p class="text-sm text-slate-500 py-4 text-center">Tidak ada permintaan bergabung yang menunggu persetujuan.</p>
    @else
        <div class="divide-y divide-slate-100">
            @foreach($permintaanList as $req)
                @php $calon = $req->user; @endphp
                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <p class="font-semibold text-sm text-slate-800">{{ $calon->nama_lengkap }}</p>
                        <p class="text-xs text-slate-500">{{ $calon->email }} · WA: {{ $calon->no_wa }}</p>
                        <p class="text-xs text-slate-500">Alamat: {{ $calon->alamat ?: 'Belum diisi' }}</p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <form action="{{ route('komunitas.permintaan.terima', [$komunitas, $calon]) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-3.5 py-2 rounded-xl text-xs transition">
                                Terima
                            </button>
                        </form>
                        <form action="{{ route('komunitas.permintaan.tolak', [$komunitas, $calon]) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold px-3.5 py-2 rounded-xl text-xs transition">
                                Tolak
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>

<!-- Tab 2: Daftar Anggota Aktif -->
<section id="tab_anggota" class="kelola-panel hidden bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
    <div>
        <h2 class="text-base font-bold text-slate-800">Daftar Anggota Aktif</h2>
        <p class="text-xs text-slate-500">Kontak, alamat, undangan menjadi pengurus, serta pengelolaan keanggotaan.</p>
    </div>

    <div class="divide-y divide-slate-100">
        @foreach($anggotaList as $item)
            @php
                $member = $item->user;
                $isPengurus = $item->role === 'admin';
                $isPendiri = (int) $member->user_id === (int) $komunitas->pembuat_id;
                $isSelf = (int) $member->user_id === (int) $user->user_id;
            @endphp
            <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="min-w-0 space-y-0.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="font-semibold text-sm text-slate-800">
                            {{ $member->nama_lengkap }}
                            @if($isSelf)
                                <span class="text-xs font-normal text-slate-400">(Anda)</span>
                            @endif
                        </p>

                        @if($isPengurus)
                            <span class="text-[11px] font-semibold bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded-full">
                                Pengelola
                            </span>
                        @elseif($item->status_tawaran_admin === 'pending')
                            <span class="text-[11px] font-semibold bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full">
                                Menunggu Konfirmasi Undangan
                            </span>
                        @else
                            <span class="text-[11px] font-medium bg-slate-100 text-slate-600 px-2 py-0.5 rounded-full">
                                Peserta
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-500">{{ $member->email }} · WA: {{ $member->no_wa }}</p>
                    <p class="text-xs text-slate-500">Alamat: {{ $member->alamat ?: 'Belum dilengkapi' }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @if(!$isPengurus && $item->status_tawaran_admin === 'none')
                        <form action="{{ route('komunitas.tawaran.kirim', [$komunitas, $member]) }}" method="POST">
                            @csrf
                            <button type="submit"
                                    class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold px-3 py-1.5 rounded-xl text-xs transition">
                                Undang Jadi Pengurus
                            </button>
                        </form>
                    @endif

                    @if(!$isPendiri && !$isSelf)
                        <form action="{{ route('komunitas.anggota.keluarkan', [$komunitas, $member]) }}" method="POST"
                              data-confirm="{{ 'Keluarkan ' . $member->nama_lengkap . ' dari komunitas ini?' }}" data-confirm-label="Ya, keluarkan">
                            @csrf
                            <button type="submit"
                                    class="bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold px-3 py-1.5 rounded-xl text-xs transition">
                                Keluarkan
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</section>

<!-- Tab 3: Persetujuan Barang Baru & Moderasi -->
<section id="tab_barang" class="kelola-panel hidden space-y-5">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <div>
            <h2 class="text-base font-bold text-slate-800">Persetujuan Barang Baru</h2>
            <p class="text-xs text-slate-500">Barang yang diajukan warga komunitas tidak muncul di katalog sebelum disetujui.</p>
        </div>

        @if($barangPendingList->isEmpty())
            <p class="text-sm text-slate-500 py-4 text-center">Tidak ada barang baru yang menunggu persetujuan.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($barangPendingList as $bp)
                    <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-start gap-3 min-w-0">
                            <img src="{{ asset('storage/' . $bp->foto_barang) }}" alt="{{ $bp->nama_barang }}"
                                 class="w-16 h-16 object-cover rounded-xl border border-slate-200 shrink-0">
                            <div class="min-w-0">
                                <p class="font-bold text-sm text-slate-800">{{ $bp->nama_barang }}</p>
                                <p class="text-xs text-slate-500">Pemilik: {{ $bp->pemilik->nama_lengkap ?? '-' }}</p>
                                @if($bp->deskripsi)
                                    <p class="text-xs text-slate-600 mt-1">{{ $bp->deskripsi }}</p>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                            <form action="{{ route('komunitas.barang.setujui', [$komunitas, $bp]) }}" method="POST">
                                @csrf
                                <button type="submit"
                                        class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-3.5 py-2 rounded-xl text-xs transition">
                                    Setujui
                                </button>
                            </form>
                            <form action="{{ route('komunitas.barang.tolak', [$komunitas, $bp]) }}" method="POST" class="flex gap-1.5">
                                @csrf
                                <input type="text" name="catatan_admin" placeholder="Alasan (opsional)"
                                       class="px-2.5 py-1.5 border border-slate-300 rounded-xl text-xs w-36">
                                <button type="submit"
                                        class="bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold px-3 py-2 rounded-xl text-xs transition">
                                    Tolak
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
        <h3 class="text-base font-bold text-slate-800">Daftar Barang Komunitas ({{ $barangList->count() }})</h3>
        @if($barangList->isEmpty())
            <p class="text-sm text-slate-500">Belum ada barang yang diproses di komunitas ini.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($barangList as $barang)
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <img src="{{ asset('storage/' . $barang->foto_barang) }}" alt="{{ $barang->nama_barang }}"
                                 class="w-12 h-12 object-cover rounded-xl border border-slate-200 shrink-0">
                            <div class="min-w-0">
                                <a href="{{ route('barang.show', [$komunitas, $barang]) }}" class="font-semibold text-sm text-slate-800 hover:text-indigo-600 truncate block">
                                    {{ $barang->nama_barang }}
                                </a>
                                <p class="text-xs text-slate-500">
                                    Pemilik: {{ $barang->pemilik->nama_lengkap ?? '-' }} ·
                                    Status: {{ ucfirst($barang->status_persetujuan) }} ·
                                    Ketersediaan: {{ ucfirst($barang->status_barang) }}
                                </p>
                            </div>
                        </div>

                        @if($barang->status_barang === 'tersedia')
                            <form action="{{ route('komunitas.barang.hapus', [$komunitas, $barang]) }}" method="POST"
                                  data-confirm="{{ 'Hapus barang ' . $barang->nama_barang . '?' }}" data-confirm-label="Ya, hapus">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold px-3 py-1.5 rounded-xl text-xs transition">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</section>

<!-- Tab 4: Pemantauan Pergerakan Barang (4 Tahap + Pengingat WA) -->
<section id="tab_pergerakan" class="kelola-panel hidden space-y-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h2 class="text-base font-bold text-slate-800">Pemantauan Pergerakan Barang</h2>
        <p class="text-xs text-slate-500">
            Pantau posisi setiap peminjaman melalui 4 tahap (Diajukan → Disetujui → Diterima Peminjam → Dikembalikan) dan kirim pengingat WhatsApp.
        </p>
    </div>

    @if($transaksiList->isEmpty())
        <div class="bg-white rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">
            Belum ada riwayat pergerakan peminjaman di komunitas ini.
        </div>
    @else
        <div class="space-y-4">
            @foreach($transaksiList as $trx)
                @include('transaksi._card', ['trx' => $trx, 'komunitas' => $komunitas, 'showActions' => false, 'showWaReminder' => true])
            @endforeach
        </div>
    @endif
</section>

<!-- Tab 5: Laporan Masalah Komunitas -->
<section id="tab_laporan" class="kelola-panel hidden bg-white rounded-2xl border border-slate-200 shadow-sm p-5 space-y-4">
    <div>
        <h2 class="text-base font-bold text-slate-800">Laporan Masalah Masuk</h2>
        <p class="text-xs text-slate-500">Tinjau laporan anggota, beri tanggapan, dan perbarui status penanganannya.</p>
    </div>

    @if($laporanList->isEmpty())
        <p class="text-sm text-slate-500 py-4 text-center">Belum ada laporan masalah yang masuk.</p>
    @else
        <div class="space-y-4">
            @foreach($laporanList as $laporan)
                <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50/50 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h3 class="font-bold text-sm text-slate-800">{{ $laporan->judul_laporan }}</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Pelapor: <span class="font-medium text-slate-700">{{ $laporan->pelapor->nama_lengkap ?? '-' }}</span>
                                @if($laporan->barang)
                                    · Barang: {{ $laporan->barang->nama_barang }}
                                @endif
                                @if($laporan->terlapor)
                                    · Rekan Terkait: {{ $laporan->terlapor->nama_lengkap }}
                                @endif
                            </p>
                        </div>

                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $laporan->status_laporan === 'selesai' ? 'bg-emerald-100 text-emerald-800' : ($laporan->status_laporan === 'ditinjau' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                            {{ ucfirst($laporan->status_laporan) }}
                        </span>
                    </div>

                    <p class="text-xs sm:text-sm text-slate-700">{{ $laporan->deskripsi_masalah }}</p>

                    @if($laporan->bukti_foto)
                        <a href="{{ asset('storage/' . $laporan->bukti_foto) }}" target="_blank" class="inline-block">
                            <img src="{{ asset('storage/' . $laporan->bukti_foto) }}" alt="Bukti laporan"
                                 class="h-28 w-40 object-cover rounded-xl border border-slate-300">
                        </a>
                    @endif

                    <form action="{{ route('laporan.update', [$komunitas, $laporan]) }}" method="POST"
                          class="pt-3 border-t border-slate-200 flex flex-col sm:flex-row gap-2">
                        @csrf
                        @method('PATCH')
                        <select name="status_laporan" class="px-3 py-2 border border-slate-300 rounded-xl text-xs bg-white font-medium">
                            <option value="baru" {{ $laporan->status_laporan === 'baru' ? 'selected' : '' }}>Baru</option>
                            <option value="ditinjau" {{ $laporan->status_laporan === 'ditinjau' ? 'selected' : '' }}>Ditinjau</option>
                            <option value="selesai" {{ $laporan->status_laporan === 'selesai' ? 'selected' : '' }}>Selesai</option>
                        </select>
                        <input type="text" name="tanggapan_admin" value="{{ $laporan->tanggapan_admin }}"
                               placeholder="Tulis tanggapan untuk pelapor..."
                               class="flex-1 px-3 py-2 border border-slate-300 rounded-xl text-xs bg-white">
                        <button type="submit"
                                class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2 rounded-xl text-xs transition shrink-0">
                            Simpan Tindak Lanjut
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
</section>

<script>
function switchKelolaTab(panelId, btn) {
    document.querySelectorAll('.kelola-panel').forEach(p => p.classList.add('hidden'));
    document.getElementById(panelId).classList.remove('hidden');

    document.querySelectorAll('.kelola-tab').forEach(b => {
        b.classList.remove('bg-indigo-600', 'text-white');
        b.classList.add('bg-white', 'border', 'border-slate-200', 'text-slate-700');
    });
    btn.classList.remove('bg-white', 'border', 'border-slate-200', 'text-slate-700');
    btn.classList.add('bg-indigo-600', 'text-white');
}
</script>
@endsection
