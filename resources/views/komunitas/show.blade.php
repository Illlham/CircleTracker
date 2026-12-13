@extends('layouts.app')
@section('title', $komunitas->nama_komunitas)

@section('content')
<div class="mb-4 flex items-center justify-between gap-2">
    <a href="{{ route('beranda') }}" class="inline-flex items-center gap-1 text-xs sm:text-sm text-slate-500 hover:text-indigo-600">
        ← Semua Komunitas
    </a>
    <span class="text-xs font-medium px-2.5 py-0.5 rounded-full {{ $komunitas->visibilitas === 'publik' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
        Komunitas {{ ucfirst($komunitas->visibilitas) }}
    </span>
</div>

@if($keanggotaan && $keanggotaan->status_tawaran_admin === 'pending')
    <div class="mb-5 p-4 sm:p-5 rounded-2xl bg-amber-50 border border-amber-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-sm font-bold text-amber-900">Undangan Menjadi Pengurus Komunitas</p>
            <p class="text-xs sm:text-sm text-amber-800 mt-0.5">
                Pengelola komunitas mengundang Anda untuk ikut membantu mengelola anggota, persetujuan barang, dan pemantauan di {{ $komunitas->nama_komunitas }}.
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <form action="{{ route('komunitas.tawaran.terima', $komunitas) }}" method="POST">
                @csrf
                <button type="submit"
                        class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2 rounded-xl text-xs sm:text-sm transition">
                    Terima
                </button>
            </form>
            <form action="{{ route('komunitas.tawaran.tolak', $komunitas) }}" method="POST">
                @csrf
                <button type="submit"
                        class="bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-semibold px-4 py-2 rounded-xl text-xs sm:text-sm transition">
                    Tolak
                </button>
            </form>
        </div>
    </div>
@endif

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-800">{{ $komunitas->nama_komunitas }}</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
            {{ $komunitas->deskripsi ?: 'Katalog inventaris dan peminjaman barang komunitas.' }}
        </p>
    </div>

    <div class="flex flex-wrap gap-2">
        @if($keanggotaan && $keanggotaan->role === 'admin')
            <a href="{{ route('komunitas.kelola', $komunitas) }}"
               class="inline-flex items-center justify-center gap-1.5 bg-slate-800 hover:bg-slate-900 text-white font-semibold px-4 py-2.5 rounded-xl text-xs sm:text-sm shadow-sm transition">
                Kelola Komunitas
            </a>
        @endif
        <a href="{{ route('barang.create', $komunitas) }}"
           class="inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2.5 rounded-xl text-xs sm:text-sm shadow-sm transition">
            + Tambah Barang
        </a>
        <a href="{{ route('transaksi.create', $komunitas) }}"
           class="inline-flex items-center justify-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-xl text-xs sm:text-sm shadow-sm transition">
            Ajukan Pinjam
        </a>
        <button type="button" onclick="document.getElementById('modal_laporan').classList.remove('hidden')"
                class="inline-flex items-center justify-center gap-1.5 bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-semibold px-4 py-2.5 rounded-xl text-xs sm:text-sm transition">
            Laporkan Masalah
        </button>
    </div>
</div>

<!-- Pencarian & Filter Ketersediaan -->
<form action="{{ route('komunitas.show', $komunitas) }}" method="GET" class="bg-white p-3.5 rounded-2xl border border-slate-200 shadow-sm mb-6 space-y-3">
    <div class="flex gap-2">
        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}"
               placeholder="Cari nama barang atau deskripsi..."
               class="flex-1 px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
        @if(!empty($filters['status']))
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
        @endif
        @if(!empty($filters['milik_saya']))
            <input type="hidden" name="milik_saya" value="{{ $filters['milik_saya'] }}">
        @endif
        <button type="submit"
                class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 rounded-xl text-sm font-medium transition shrink-0">
            Cari
        </button>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs">
        @php
            $activeStatus = $filters['status'] ?? '';
            $milikSaya = !empty($filters['milik_saya']);
            $qParam = $filters['q'] ?? null;
        @endphp

        <a href="{{ route('komunitas.show', array_merge([$komunitas], array_filter(['q' => $qParam]))) }}"
           class="px-3 py-1.5 rounded-full font-medium transition {{ !$activeStatus && !$milikSaya ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
            Semua
        </a>
        <a href="{{ route('komunitas.show', array_merge([$komunitas], array_filter(['q' => $qParam, 'status' => 'tersedia', 'milik_saya' => $milikSaya ? 1 : null]))) }}"
           class="px-3 py-1.5 rounded-full font-medium transition {{ $activeStatus === 'tersedia' ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
            Tersedia
        </a>
        <a href="{{ route('komunitas.show', array_merge([$komunitas], array_filter(['q' => $qParam, 'status' => 'dipinjam', 'milik_saya' => $milikSaya ? 1 : null]))) }}"
           class="px-3 py-1.5 rounded-full font-medium transition {{ $activeStatus === 'dipinjam' ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
            Habis / Dipinjam
        </a>
        <a href="{{ route('komunitas.show', array_merge([$komunitas], array_filter(['q' => $qParam, 'status' => $activeStatus ?: null, 'milik_saya' => $milikSaya ? null : 1]))) }}"
           class="px-3 py-1.5 rounded-full font-medium transition {{ $milikSaya ? 'bg-indigo-100 text-indigo-700 ring-1 ring-indigo-300' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
            Barang Saya
        </a>
    </div>
</form>

<!-- Katalog Barang Disetujui -->
@if($barangKomunitas->isEmpty())
    <div class="bg-white p-8 rounded-2xl border border-dashed border-slate-300 text-center">
        @if(!empty($filters['q']) || !empty($filters['status']) || !empty($filters['milik_saya']))
            <p class="text-slate-600 text-sm mb-3">Tidak ada barang yang sesuai dengan filter pencarian Anda.</p>
            <a href="{{ route('komunitas.show', $komunitas) }}" class="inline-block text-sm font-semibold text-indigo-600 hover:underline">
                Reset Filter
            </a>
        @else
            <p class="text-slate-600 text-sm mb-4">Belum ada barang yang tampil di katalog komunitas ini.</p>
            <a href="{{ route('barang.create', $komunitas) }}"
               class="inline-flex items-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm transition">
                + Tambah Barang Pertama
            </a>
        @endif
    </div>
@else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @foreach($barangKomunitas as $barang)
            @php
                $isOwner = (int) $barang->pemilik_id === (int) $user->user_id;
                $isTersedia = $barang->status_barang === 'tersedia';
            @endphp
            <article class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
                <div>
                    <a href="{{ route('barang.show', [$komunitas, $barang]) }}" class="block relative bg-slate-100 aspect-[4/3] overflow-hidden">
                        <img src="{{ asset('storage/' . $barang->foto_barang) }}"
                             alt="{{ $barang->nama_barang }}"
                             class="w-full h-full object-cover hover:scale-105 transition duration-300">
                        <span class="absolute top-3 right-3 text-xs font-semibold px-2.5 py-1 rounded-full shadow-sm {{ $isTersedia ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white' }}">
                            {{ $isTersedia ? 'Tersedia' : 'Habis / Dipinjam' }}
                        </span>
                    </a>

                    <div class="p-4">
                        <a href="{{ route('barang.show', [$komunitas, $barang]) }}" class="font-bold text-slate-800 hover:text-indigo-600 transition line-clamp-1">
                            {{ $barang->nama_barang }}
                        </a>

                        <p class="text-xs text-slate-500 mt-1">
                            Pemilik:
                            <span class="font-medium text-slate-700">
                                {{ $isOwner ? 'Anda' : ($barang->pemilik->nama_lengkap ?? '-') }}
                            </span>
                        </p>

                        @if($barang->deskripsi)
                            <p class="text-xs text-slate-600 mt-2 line-clamp-2">{{ $barang->deskripsi }}</p>
                        @endif

                        @if(!$isTersedia && $barang->transaksiAktif)
                            <div class="mt-3 p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                                <p class="font-medium truncate">Peminjam: {{ $barang->transaksiAktif->namaPeminjam() }}</p>
                                <p class="text-amber-700 mt-0.5">
                                    Est. kembali: {{ $barang->transaksiAktif->estimasi_kembali->format('d M Y') }}
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="px-4 pb-4 pt-2 border-t border-slate-100 flex flex-wrap items-center gap-2">
                    @if($isTersedia)
                        <a href="{{ route('transaksi.create', [$komunitas, $barang]) }}"
                           class="flex-1 text-center bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2 px-3 rounded-xl text-xs transition">
                            Pinjam
                        </a>
                    @endif

                    <a href="{{ route('barang.show', [$komunitas, $barang]) }}"
                       class="{{ $isTersedia ? '' : 'flex-1' }} text-center bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium py-2 px-3 rounded-xl text-xs transition">
                        Detail
                    </a>

                    @if($isOwner)
                        <a href="{{ route('barang.edit', [$komunitas, $barang]) }}"
                           class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-medium py-2 px-3 rounded-xl text-xs transition">
                            Edit
                        </a>

                        @if($isTersedia)
                            <form action="{{ route('barang.destroy', [$komunitas, $barang]) }}" method="POST"
                                  onsubmit="return confirm('Hapus barang {{ $barang->nama_barang }} dari katalog?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="bg-rose-50 hover:bg-rose-100 text-rose-700 font-medium py-2 px-3 rounded-xl text-xs transition">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@endif

<!-- Daftar Barang yang Diajukan Pemilik (Pending / Disetujui / Ditolak) -->
@if($barangPengajuanSaya->isNotEmpty())
    <section class="mt-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h2 class="text-base font-bold text-slate-800 mb-1">Barang yang Anda Ajukan ({{ $barangPengajuanSaya->count() }})</h2>
        <p class="text-xs text-slate-500 mb-4">Pantau status persetujuan barang milik Anda di komunitas ini.</p>

        <div class="divide-y divide-slate-100">
            @foreach($barangPengajuanSaya as $itemSaya)
                @php
                    $badgeStatus = match ($itemSaya->status_persetujuan) {
                        'disetujui' => 'bg-emerald-100 text-emerald-800',
                        'ditolak'   => 'bg-rose-100 text-rose-700',
                        default     => 'bg-amber-100 text-amber-800',
                    };
                    $labelStatus = match ($itemSaya->status_persetujuan) {
                        'disetujui' => 'Disetujui (Tampil di Katalog)',
                        'ditolak'   => 'Ditolak',
                        default     => 'Menunggu Persetujuan',
                    };
                @endphp
                <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="{{ asset('storage/' . $itemSaya->foto_barang) }}" alt="{{ $itemSaya->nama_barang }}"
                             class="w-12 h-12 object-cover rounded-xl border border-slate-200 shrink-0">
                        <div class="min-w-0">
                            <a href="{{ route('barang.show', [$komunitas, $itemSaya]) }}" class="font-semibold text-sm text-slate-800 hover:text-indigo-600 truncate block">
                                {{ $itemSaya->nama_barang }}
                            </a>
                            @if($itemSaya->status_persetujuan === 'ditolak' && $itemSaya->catatan_admin)
                                <p class="text-xs text-rose-600 mt-0.5">Catatan: {{ $itemSaya->catatan_admin }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $badgeStatus }}">
                            {{ $labelStatus }}
                        </span>
                        <a href="{{ route('barang.edit', [$komunitas, $itemSaya]) }}"
                           class="text-xs font-medium text-indigo-600 hover:underline">
                            Edit
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </section>
@endif

<!-- Riwayat Laporan Saya -->
@if($laporanSaya->isNotEmpty())
    <section class="mt-6 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h2 class="text-base font-bold text-slate-800 mb-3">Laporan Masalah yang Anda Kirim</h2>
        <div class="divide-y divide-slate-100">
            @foreach($laporanSaya as $lap)
                <div class="py-3 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-semibold text-sm text-slate-800">{{ $lap->judul_laporan }}</p>
                        <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full {{ $lap->status_laporan === 'selesai' ? 'bg-emerald-100 text-emerald-800' : ($lap->status_laporan === 'ditinjau' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                            {{ ucfirst($lap->status_laporan) }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-600">{{ $lap->deskripsi_masalah }}</p>
                    @if($lap->tanggapan_admin)
                        <p class="text-xs text-indigo-700 bg-indigo-50 px-3 py-1.5 rounded-lg mt-1">
                            Tanggapan Pengelola: {{ $lap->tanggapan_admin }}
                        </p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif

<!-- Modal Laporkan Masalah -->
<div id="modal_laporan" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white w-full max-w-lg rounded-2xl shadow-xl border border-slate-200 p-5 sm:p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-slate-800">Laporkan Masalah ke Pengelola</h2>
            <button type="button" onclick="document.getElementById('modal_laporan').classList.add('hidden')"
                    class="text-slate-400 hover:text-slate-600 text-lg font-bold px-2">
                ×
            </button>
        </div>

        <form action="{{ route('laporan.store', $komunitas) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div>
                <label for="judul_laporan" class="block text-sm font-medium text-slate-700 mb-1">
                    Judul Laporan <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="judul_laporan" name="judul_laporan" value="{{ old('judul_laporan') }}"
                       placeholder="Contoh: Barang terlambat dikembalikan / kondisi rusak" required
                       class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-rose-500">
            </div>

            <div>
                <label for="deskripsi_masalah" class="block text-sm font-medium text-slate-700 mb-1">
                    Deskripsi Masalah <span class="text-rose-500">*</span>
                </label>
                <textarea id="deskripsi_masalah" name="deskripsi_masalah" rows="3" required
                          placeholder="Jelaskan kronologi atau kendala yang dialami..."
                          class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-rose-500">{{ old('deskripsi_masalah') }}</textarea>
            </div>

            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label for="laporan_barang_id" class="block text-xs font-medium text-slate-700 mb-1">Barang Terkait (Opsional)</label>
                    <select id="laporan_barang_id" name="barang_id"
                            class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs bg-white">
                        <option value="">-- Tidak ada --</option>
                        @foreach($semuaBarangDisetujui as $b)
                            <option value="{{ $b->barang_id }}">{{ $b->nama_barang }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="laporan_terlapor_id" class="block text-xs font-medium text-slate-700 mb-1">Rekan Terkait (Opsional)</label>
                    <select id="laporan_terlapor_id" name="terlapor_id"
                            class="w-full px-3 py-2 border border-slate-300 rounded-xl text-xs bg-white">
                        <option value="">-- Tidak ada --</option>
                        @foreach($anggotaKomunitas as $rekan)
                            <option value="{{ $rekan->user_id }}">{{ $rekan->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="bukti_foto" class="block text-sm font-medium text-slate-700 mb-1">Bukti Foto (Opsional)</label>
                <input type="file" id="bukti_foto" name="bukti_foto" accept="image/jpeg,image/png,image/webp"
                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:font-semibold file:bg-rose-50 file:text-rose-700 border border-slate-300 rounded-xl p-1.5">
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('modal_laporan').classList.add('hidden')"
                        class="px-4 py-2 rounded-xl border border-slate-300 text-xs sm:text-sm text-slate-700 font-medium">
                    Batal
                </button>
                <button type="submit"
                        class="bg-rose-600 hover:bg-rose-700 text-white font-semibold px-5 py-2 rounded-xl text-xs sm:text-sm transition">
                    Kirim Laporan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
