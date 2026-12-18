@extends('layouts.app')
@section('title', $barang->nama_barang)

@section('content')
@php
    $isOwner = (int) $barang->pemilik_id === (int) $user->user_id;
    $isTersedia = $barang->status_barang === 'tersedia';
@endphp

<div class="max-w-3xl mx-auto">
    @if($isOwner)
        <a href="{{ route('barang.saya', $komunitas) }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-indigo-600 mb-4">
            ← Kembali ke Barang Saya
        </a>
    @else
        <a href="{{ route('komunitas.show', $komunitas) }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-indigo-600 mb-4">
            ← Kembali ke Katalog
        </a>
    @endif

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="grid md:grid-cols-2">
            <div class="bg-slate-100 aspect-[4/3] md:aspect-auto">
                <img src="{{ asset('storage/' . $barang->foto_barang) }}"
                     alt="{{ $barang->nama_barang }}"
                     class="w-full h-full object-cover">
            </div>

            <div class="p-5 sm:p-6 flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-2">
                        @if($barang->status_persetujuan === 'disetujui')
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $isTersedia ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                {{ $isTersedia ? ($isOwner ? 'Tersedia' : 'Tersedia untuk Dipinjam') : 'Sedang Dipinjam' }}
                            </span>
                        @else
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $barang->status_persetujuan === 'ditolak' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $barang->status_persetujuan === 'ditolak' ? 'Ditolak' : 'Menunggu Persetujuan' }}
                            </span>
                        @endif
                        @if($isOwner)
                            <span class="text-[11px] font-semibold bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded-full">Milik Anda</span>
                        @endif
                    </div>

                    @if($barang->status_persetujuan === 'ditolak')
                        <p class="mb-2 text-xs rounded-xl bg-rose-50 border border-rose-200 text-rose-900 px-3 py-2">
                            Alasan penolakan: {{ $barang->catatan_admin ?: 'Tidak ada catatan dari pengurus.' }}
                        </p>
                    @elseif($barang->status_persetujuan === 'pending')
                        <p class="mb-2 text-xs rounded-xl bg-amber-50 border border-amber-200 text-amber-900 px-3 py-2">
                            Belum tampil di katalog sampai disetujui pengurus.
                        </p>
                    @endif

                    <h1 class="text-xl font-bold text-slate-800">{{ $barang->nama_barang }}</h1>
                    <p class="text-xs text-slate-500 mt-1">
                        Pemilik: <span class="font-medium text-slate-700">{{ $isOwner ? 'Anda' : ($barang->pemilik->nama_lengkap ?? '-') }}</span>
                    </p>

                    <div class="mt-4 text-sm text-slate-600 leading-relaxed">
                        {{ $barang->deskripsi ?: 'Tidak ada deskripsi tambahan.' }}
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex flex-wrap gap-2">
                    @if($isTersedia && $barang->status_persetujuan === 'disetujui')
                        <a href="{{ route('transaksi.create', [$komunitas, $barang]) }}"
                           class="flex-1 text-center bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-4 rounded-xl text-sm transition">
                            {{ $isOwner ? 'Catat Peminjam' : 'Ajukan Pinjam Barang Ini' }}
                        </a>
                    @endif

                    @if($isOwner)
                        <a href="{{ route('barang.edit', [$komunitas, $barang]) }}"
                           class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-semibold py-2.5 px-4 rounded-xl text-sm transition">
                            Edit
                        </a>
                        @if($isTersedia)
                            <form action="{{ route('barang.destroy', [$komunitas, $barang]) }}" method="POST"
                                  data-confirm="Hapus barang ini dari katalog?" data-confirm-label="Ya, hapus">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold py-2.5 px-4 rounded-xl text-sm transition">
                                    Hapus
                                </button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($barang->transaksiAktif)
        <div class="mt-5">
            <h2 class="text-sm font-bold text-slate-800 mb-2">Transaksi Berjalan</h2>
            @include('transaksi._card', ['trx' => $barang->transaksiAktif, 'komunitas' => $komunitas, 'showActions' => true, 'showWaReminder' => true])
        </div>
    @endif

    <div class="mt-6 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <h2 class="text-base font-bold text-slate-800 mb-3">Riwayat Peminjaman</h2>
        @if($barang->transaksi->isEmpty())
            <p class="text-sm text-slate-500">Barang ini belum pernah dipinjam.</p>
        @else
            <div class="divide-y divide-slate-100">
                @foreach($barang->transaksi as $trx)
                    @php
                        $riwayatBadge = match ($trx->status_transaksi) {
                            'dikembalikan' => 'bg-emerald-100 text-emerald-800',
                            'ditolak'      => 'bg-rose-100 text-rose-700',
                            'diterima'     => 'bg-amber-100 text-amber-800',
                            default        => 'bg-indigo-100 text-indigo-800',
                        };
                    @endphp
                    <div class="py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-sm">
                        <div>
                            <p class="font-semibold text-slate-800">
                                {{ $trx->namaPeminjam() }}
                                <span class="ml-1 text-xs font-normal text-slate-500">
                                    ({{ $trx->peminjam_id ? 'Rekan Komunitas' : 'Pihak Luar' }})
                                </span>
                            </p>
                            <p class="text-xs text-slate-500">
                                Pinjam: {{ $trx->tanggal_pinjam->format('d M Y') }} · Est. Kembali: {{ $trx->estimasi_kembali->format('d M Y') }}
                                · Jaminan: {{ $trx->jenis_jaminan }}
                            </p>
                        </div>
                        <span class="self-start sm:self-center text-xs font-semibold px-2.5 py-1 rounded-full {{ $riwayatBadge }}">
                            {{ $trx->labelStatus() }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
@endsection
