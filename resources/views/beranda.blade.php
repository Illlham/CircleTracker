@extends('layouts.app')
@section('title', 'Beranda Komunitas')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Halo, {{ $user->nama_lengkap }}!</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Kelola komunitas yang Anda ikuti, temukan komunitas publik, atau buat ruang komunitas baru.
            </p>
        </div>

        @if(!$user->hasProfilPenjaminLengkap())
            <a href="{{ route('profil.edit') }}"
               class="inline-flex items-center justify-center gap-1.5 bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-800 font-semibold px-3.5 py-2 rounded-xl text-xs transition shrink-0">
                Lengkapi Alamat & Penjamin Profil →
            </a>
        @endif
    </div>

    <!-- Komunitas yang Sudah Diikuti -->
    <section class="space-y-3">
        <h2 class="text-base font-bold text-slate-800">Komunitas Anda ({{ $komunitasList->count() }})</h2>

        @if($komunitasList->isEmpty())
            <div class="bg-white p-6 rounded-2xl border border-dashed border-slate-300 text-center text-sm text-slate-500">
                Anda belum tergabung di komunitas mana pun. Cari komunitas publik, ajukan lewat kode undangan, atau buat komunitas baru di bawah.
            </div>
        @else
            <div class="grid sm:grid-cols-2 gap-4">
                @foreach($komunitasList as $item)
                    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold text-base text-slate-800">{{ $item->nama_komunitas }}</h3>
                                <div class="flex flex-wrap gap-1 shrink-0">
                                    <span class="text-[11px] font-medium px-2 py-0.5 rounded-full {{ $item->visibilitas === 'publik' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                        {{ ucfirst($item->visibilitas) }}
                                    </span>
                                    @if($item->pivot->status_tawaran_admin === 'pending')
                                        <span class="text-[11px] font-semibold bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full">
                                            Ada Undangan Pengurus
                                        </span>
                                    @elseif($item->pivot->role === 'admin')
                                        <span class="text-[11px] font-semibold bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded-full">
                                            Pengelola
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if($item->deskripsi)
                                <p class="text-xs text-slate-500 mt-1.5 line-clamp-2">{{ $item->deskripsi }}</p>
                            @endif

                            <div class="flex items-center gap-3 text-xs text-slate-500 mt-3">
                                <span>{{ $item->anggota_aktif_count }} anggota</span>
                                <span>·</span>
                                <span>{{ $item->barang_disetujui_count }} barang</span>
                                <span>·</span>
                                <span class="font-mono text-slate-600">{{ $item->kode_undangan }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                            <a href="{{ route('komunitas.show', $item) }}"
                               class="flex-1 text-center bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-3 rounded-xl text-xs transition">
                                Buka Komunitas
                            </a>
                            @if($item->pivot->role === 'admin')
                                <a href="{{ route('komunitas.kelola', $item) }}"
                                   class="text-center bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold py-2 px-3 rounded-xl text-xs transition">
                                    Kelola Komunitas
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Pengajuan Bergabung Pending -->
    @if($komunitasPending->isNotEmpty())
        <section class="space-y-3">
            <h2 class="text-base font-bold text-slate-800">Menunggu Persetujuan ({{ $komunitasPending->count() }})</h2>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach($komunitasPending as $pending)
                    <div class="bg-amber-50/70 p-4 rounded-2xl border border-amber-200 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-bold text-sm text-slate-800 truncate">{{ $pending->nama_komunitas }}</p>
                            <p class="text-xs text-amber-800 mt-0.5">Permintaan bergabung sedang ditinjau pengelola</p>
                        </div>
                        <span class="shrink-0 text-[11px] font-semibold bg-amber-100 text-amber-800 px-2.5 py-1 rounded-full">
                            Menunggu
                        </span>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- Cari Komunitas Publik -->
    <section class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-800">Cari Komunitas Publik</h2>
                <p class="text-xs text-slate-500 mt-0.5">Temukan komunitas terbuka di sekitar Anda dan ajukan permintaan bergabung.</p>
            </div>
        </div>

        <form action="{{ route('beranda') }}" method="GET" class="flex gap-2">
            <input type="text" name="q" value="{{ $search }}"
                   placeholder="Cari nama atau deskripsi komunitas..."
                   class="flex-1 px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <button type="submit"
                    class="bg-slate-800 hover:bg-slate-900 text-white px-4 py-2 rounded-xl text-sm font-medium transition shrink-0">
                Cari
            </button>
        </form>

        @if($komunitasPublik->isEmpty())
            <p class="text-xs sm:text-sm text-slate-500 text-center py-4">
                Tidak ada komunitas publik yang ditemukan.
            </p>
        @else
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach($komunitasPublik as $publik)
                    @php $statusSaya = $statusKeanggotaan[$publik->komunitas_id] ?? null; @endphp
                    <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 flex flex-col justify-between gap-3">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="font-bold text-sm text-slate-800">{{ $publik->nama_komunitas }}</h3>
                                <span class="text-[11px] text-slate-500 shrink-0">{{ $publik->anggota_aktif_count }} anggota</span>
                            </div>
                            @if($publik->deskripsi)
                                <p class="text-xs text-slate-500 mt-1 line-clamp-2">{{ $publik->deskripsi }}</p>
                            @endif
                        </div>

                        <div>
                            @if($statusSaya === 'aktif')
                                <a href="{{ route('komunitas.show', $publik) }}"
                                   class="inline-block w-full text-center bg-indigo-50 text-indigo-700 font-semibold py-2 px-3 rounded-xl text-xs">
                                    Sudah Bergabung · Buka
                                </a>
                            @elseif($statusSaya === 'pending')
                                <span class="inline-block w-full text-center bg-amber-100 text-amber-800 font-semibold py-2 px-3 rounded-xl text-xs">
                                    Menunggu Persetujuan
                                </span>
                            @elseif($statusSaya === 'dikeluarkan')
                                <span class="inline-block w-full text-center bg-rose-50 text-rose-700 font-medium py-2 px-3 rounded-xl text-xs">
                                    Akses Dinonaktifkan
                                </span>
                            @else
                                <form action="{{ route('komunitas.ajukan', $publik) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2 px-3 rounded-xl text-xs transition">
                                        Ajukan Bergabung
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- Buat Komunitas & Gabung via Kode Undangan -->
    <section class="grid md:grid-cols-2 gap-5">
        <!-- Buat Komunitas -->
        <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
            <span class="inline-block text-xs font-semibold bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-full mb-3">
                Ruang Komunitas Baru
            </span>
            <h2 class="text-lg font-bold text-slate-800">Buat Komunitas</h2>
            <p class="text-xs text-slate-500 mt-1 mb-4">
                Bangun ruang inventaris untuk lingkaran pertemanan, kelas, atau organisasi Anda.
            </p>

            <form action="{{ route('komunitas.store') }}" method="POST" class="space-y-3">
                @csrf
                <div>
                    <label for="nama_komunitas" class="block text-sm font-medium text-slate-700 mb-1">Nama Komunitas</label>
                    <input type="text" id="nama_komunitas" name="nama_komunitas" value="{{ old('nama_komunitas') }}"
                           placeholder="Contoh: Lab RPL Angkatan 2023" required
                           class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Visibilitas Komunitas</label>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="cursor-pointer">
                            <input type="radio" name="visibilitas" value="publik" class="sr-only peer"
                                   {{ old('visibilitas', 'publik') === 'publik' ? 'checked' : '' }}>
                            <div class="text-center py-2 px-3 rounded-xl border border-slate-300 text-xs font-medium text-slate-600 peer-checked:bg-indigo-50 peer-checked:border-indigo-600 peer-checked:text-indigo-700 transition">
                                Publik (Bisa Dicari)
                            </div>
                        </label>
                        <label class="cursor-pointer">
                            <input type="radio" name="visibilitas" value="privat" class="sr-only peer"
                                   {{ old('visibilitas') === 'privat' ? 'checked' : '' }}>
                            <div class="text-center py-2 px-3 rounded-xl border border-slate-300 text-xs font-medium text-slate-600 peer-checked:bg-indigo-50 peer-checked:border-indigo-600 peer-checked:text-indigo-700 transition">
                                Privat (Kode Undangan)
                            </div>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="deskripsi" class="block text-sm font-medium text-slate-700 mb-1">Deskripsi Singkat (Opsional)</label>
                    <textarea id="deskripsi" name="deskripsi" rows="2" placeholder="Aturan singkat peminjaman di komunitas..."
                              class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('deskripsi') }}</textarea>
                </div>

                <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 rounded-xl text-sm transition">
                    Buat Komunitas
                </button>
            </form>
        </div>

        <!-- Gabung via Kode Undangan -->
        <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div>
                <span class="inline-block text-xs font-semibold bg-emerald-50 text-emerald-700 px-2.5 py-1 rounded-full mb-3">
                    Komunitas Privat / Undangan
                </span>
                <h2 class="text-lg font-bold text-slate-800">Gabung via Kode Undangan</h2>
                <p class="text-xs text-slate-500 mt-1 mb-4">
                    Punya kode undangan dari pengelola komunitas privat? Masukkan kodenya untuk mengajukan permintaan bergabung.
                </p>

                <form action="{{ route('komunitas.join') }}" method="POST" class="space-y-3">
                    @csrf
                    <div>
                        <label for="kode_undangan" class="block text-sm font-medium text-slate-700 mb-1">Kode Undangan</label>
                        <input type="text" id="kode_undangan" name="kode_undangan" value="{{ old('kode_undangan') }}"
                               placeholder="Contoh: CT-A8K92P" required
                               class="w-full px-3.5 py-2 border border-slate-300 rounded-xl text-sm font-mono uppercase focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    </div>

                    <button type="submit"
                            class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 rounded-xl text-sm transition">
                        Ajukan Bergabung
                    </button>
                </form>
            </div>
        </div>
    </section>
</div>
@endsection
