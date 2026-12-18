@extends('layouts.app')
@section('title', 'Peminjaman Barang')

@section('content')
<div class="mb-4">
    <a href="{{ route('komunitas.show', $komunitas) }}" class="inline-flex items-center gap-1 text-xs sm:text-sm text-slate-500 hover:text-indigo-600">
        ← Kembali ke Katalog {{ $komunitas->nama_komunitas }}
    </a>
</div>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-5">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Pelacakan Peminjaman Barang</h1>
        <p class="text-sm text-slate-500 mt-0.5">
            Pantau 4 tahap pergerakan barang dan konfirmasi serah terima di {{ $komunitas->nama_komunitas }}.
        </p>
    </div>

    <a href="{{ route('transaksi.create', $komunitas) }}"
       class="inline-flex items-center justify-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm shadow-sm transition">
        + Ajukan / Catat Pinjaman
    </a>
</div>

<div class="flex flex-wrap items-center gap-2 text-xs mb-6">
    @php
        $tabs = [
            ''             => 'Semua',
            'diajukan'     => '1. Diajukan',
            'disetujui'    => '2. Disetujui',
            'diterima'     => '3. Diterima (Dipinjam)',
            'dikembalikan' => '4. Dikembalikan',
            'ditolak'      => 'Ditolak',
        ];
    @endphp
    @foreach($tabs as $val => $label)
        <a href="{{ route('transaksi.index', array_filter([$komunitas, 'status' => $val ?: null])) }}"
           class="px-3.5 py-1.5 rounded-full font-medium transition {{ ($statusFilter ?? '') === $val ? 'bg-indigo-600 text-white' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

@if($transaksiList->isEmpty())
    <div class="bg-white p-8 rounded-2xl border border-dashed border-slate-300 text-center">
        <p class="text-slate-600 text-sm mb-4">Belum ada catatan transaksi pada kategori ini.</p>
        <a href="{{ route('transaksi.create', $komunitas) }}"
           class="inline-flex items-center gap-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm transition">
            + Ajukan Peminjaman
        </a>
    </div>
@else
    <div class="space-y-4">
        @foreach($transaksiList as $trx)
            @include('transaksi._card', ['trx' => $trx, 'komunitas' => $komunitas, 'showActions' => true, 'showWaReminder' => true, 'isPengurus' => $keanggotaan?->role === 'admin'])
        @endforeach
    </div>
@endif
@endsection
