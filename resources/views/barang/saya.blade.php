@extends('layouts.app')
@section('title', 'Barang Saya')

@section('content')
@php
    $tabs = [
        ''          => ['Semua', $hitung['semua']],
        'pending'   => ['Menunggu Persetujuan', $hitung['pending']],
        'disetujui' => ['Di Katalog', $hitung['disetujui']],
        'dipinjam'  => ['Sedang Dipinjam', $hitung['dipinjam']],
        'ditolak'   => ['Ditolak', $hitung['ditolak']],
    ];
@endphp

<div class="mb-4">
    <a href="{{ route('komunitas.show', $komunitas) }}" class="inline-flex items-center gap-1 text-xs sm:text-sm text-slate-500 hover:text-indigo-600">
        ← Ke Katalog {{ $komunitas->nama_komunitas }}
    </a>
</div>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Barang Saya</h1>
        <p class="text-sm text-slate-500 mt-0.5">Pantau status persetujuan, peminjaman, dan kelola barang milik Anda di komunitas ini.</p>
    </div>
    <a href="{{ route('barang.create', $komunitas) }}"
       class="inline-flex items-center justify-center bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm shadow-sm transition">
        + Tambah Barang
    </a>
</div>

@if($pengajuanMasuk > 0)
    <a href="{{ route('transaksi.index', [$komunitas, 'status' => 'diajukan']) }}"
       class="mb-5 flex items-center justify-between gap-3 p-4 rounded-2xl bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 transition">
        <span class="text-sm text-indigo-900">
            <strong>{{ $pengajuanMasuk }} pengajuan pinjam</strong> menunggu keputusan Anda.
        </span>
        <span class="text-xs font-semibold text-indigo-700 shrink-0">Tinjau →</span>
    </a>
@endif

@if(!$isPengurus && $hitung['semua'] === 0)
    <div class="mb-5 p-4 rounded-2xl bg-white border border-slate-200 text-sm text-slate-600">
        <p class="font-semibold text-slate-800 mb-1.5">Begini alur barang Anda</p>
        <ol class="list-decimal list-inside space-y-0.5 text-xs sm:text-sm">
            <li>Anda menambahkan barang beserta fotonya.</li>
            <li>Pengurus komunitas menyetujui, lalu barang tampil di katalog.</li>
            <li>Anggota lain mengajukan pinjam, dan Anda yang memutuskan.</li>
        </ol>
    </div>
@endif

<div class="flex flex-wrap items-center gap-2 text-xs mb-5">
    @foreach($tabs as $val => [$label, $jumlah])
        <a href="{{ route('barang.saya', array_filter([$komunitas, 'status' => $val ?: null])) }}"
           @if($filter === $val) aria-current="page" @endif
           class="px-3.5 py-1.5 rounded-full font-medium transition {{ $filter === $val ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
            {{ $label }} <span class="opacity-70">({{ $jumlah }})</span>
        </a>
    @endforeach
</div>

@if($barangList->isEmpty())
    <div class="bg-white p-8 rounded-2xl border border-dashed border-slate-300 text-center">
        @if($filter !== '')
            <p class="text-slate-600 text-sm mb-3">Tidak ada barang pada kategori ini.</p>
            <a href="{{ route('barang.saya', $komunitas) }}" class="text-sm font-semibold text-indigo-600 hover:underline">Lihat semua barang</a>
        @else
            <p class="text-slate-600 text-sm mb-4">Anda belum menambahkan barang di komunitas ini.</p>
            <a href="{{ route('barang.create', $komunitas) }}"
               class="inline-flex items-center bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm transition">
                + Tambah Barang Pertama
            </a>
        @endif
    </div>
@else
    <div class="space-y-4">
        @foreach($barangList as $barang)
            @php
                $disetujui = $barang->status_persetujuan === 'disetujui';
                $ditolak = $barang->status_persetujuan === 'ditolak';
                $pending = $barang->status_persetujuan === 'pending';
                $dipinjam = $barang->status_barang === 'dipinjam';
                $aktif = $barang->transaksiAktif;
                $sisa = ($aktif && $aktif->status_transaksi === 'diterima')
                    ? (int) round(now()->startOfDay()->diffInDays($aktif->estimasi_kembali->copy()->startOfDay(), false))
                    : null;
                $bisaDicatat = $disetujui && !$dipinjam && !$aktif;
                $bisaDihapus = !$dipinjam && !$aktif;
            @endphp
            <article class="bg-white rounded-2xl border shadow-sm p-4 sm:p-5 {{ $ditolak ? 'border-rose-200' : 'border-slate-200' }}">
                <div class="flex flex-col sm:flex-row gap-4">
                    <a href="{{ route('barang.show', [$komunitas, $barang]) }}" class="shrink-0">
                        <img src="{{ asset('storage/' . $barang->foto_barang) }}" alt="{{ $barang->nama_barang }}" loading="lazy"
                             class="w-full sm:w-28 h-40 sm:h-28 object-cover rounded-xl border border-slate-200">
                    </a>

                    <div class="flex-1 min-w-0 space-y-2.5">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <a href="{{ route('barang.show', [$komunitas, $barang]) }}" class="font-bold text-base text-slate-800 hover:text-indigo-600">
                                {{ $barang->nama_barang }}
                            </a>
                            <div class="flex flex-wrap gap-1.5">
                                @if($pending)
                                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">Menunggu Persetujuan</span>
                                @elseif($ditolak)
                                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-rose-100 text-rose-700">Ditolak</span>
                                @else
                                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $dipinjam ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $dipinjam ? 'Sedang Dipinjam' : 'Tersedia' }}
                                    </span>
                                    @if($sisa !== null && $sisa < 0)
                                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-rose-600 text-white">Terlambat {{ abs($sisa) }} hari</span>
                                    @elseif($sisa === 0)
                                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-500 text-white">Jatuh tempo hari ini</span>
                                    @endif
                                @endif
                            </div>
                        </div>

                        @if($barang->deskripsi)
                            <p class="text-xs text-slate-500 line-clamp-2">{{ $barang->deskripsi }}</p>
                        @endif

                        @if($pending)
                            <p class="text-xs rounded-xl bg-amber-50 border border-amber-200 text-amber-900 px-3 py-2">
                                Barang ini belum tampil di katalog. Menunggu pengurus komunitas menyetujui.
                            </p>
                        @elseif($ditolak)
                            <div class="text-xs rounded-xl bg-rose-50 border border-rose-200 text-rose-900 px-3 py-2 space-y-1.5">
                                <p><span class="font-semibold">Alasan penolakan:</span> {{ $barang->catatan_admin ?: 'Tidak ada catatan dari pengurus.' }}</p>
                                <a href="{{ route('barang.edit', [$komunitas, $barang]) }}" class="inline-block font-semibold text-rose-700 hover:underline">
                                    Perbaiki &amp; ajukan ulang →
                                </a>
                            </div>
                        @endif

                        @if($disetujui && $barang->pengajuan_masuk_count > 0)
                            <a href="{{ route('transaksi.index', [$komunitas, 'status' => 'diajukan']) }}"
                               class="block text-xs rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900 px-3 py-2 font-medium hover:bg-indigo-100">
                                {{ $barang->pengajuan_masuk_count }} pengajuan pinjam menunggu keputusan Anda →
                            </a>
                        @endif

                        @if($aktif && in_array($aktif->status_transaksi, ['disetujui', 'diterima'], true))
                            <p class="text-xs rounded-xl bg-slate-50 border border-slate-200 text-slate-700 px-3 py-2">
                                {{ $aktif->status_transaksi === 'diterima' ? 'Dipinjam oleh' : 'Disetujui untuk' }}
                                <span class="font-semibold">{{ $aktif->namaPeminjam() }}</span>
                                · estimasi kembali {{ $aktif->estimasi_kembali->format('d M Y') }}
                                · <a href="{{ route('transaksi.index', $komunitas) }}" class="text-indigo-600 font-semibold hover:underline">Lihat pinjaman</a>
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-3 mt-3 border-t border-slate-100">
                    @if($bisaDicatat)
                        <a href="{{ route('transaksi.create', [$komunitas, $barang]) }}"
                           class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-3.5 py-2 rounded-xl text-xs transition">
                            Catat Peminjam
                        </a>
                    @endif
                    <a href="{{ route('barang.show', [$komunitas, $barang]) }}"
                       class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium px-3.5 py-2 rounded-xl text-xs transition">Detail</a>
                    <a href="{{ route('barang.edit', [$komunitas, $barang]) }}"
                       class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-medium px-3.5 py-2 rounded-xl text-xs transition">Edit</a>
                    @if($bisaDihapus)
                        <form action="{{ route('barang.destroy', [$komunitas, $barang]) }}" method="POST"
                              data-confirm="{{ 'Hapus barang ' . $barang->nama_barang . ' dari komunitas?' }}" data-confirm-label="Ya, hapus">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="bg-rose-50 hover:bg-rose-100 text-rose-700 font-medium px-3.5 py-2 rounded-xl text-xs transition">Hapus</button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>
@endif
@endsection
