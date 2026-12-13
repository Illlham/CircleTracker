@extends('layouts.app')
@section('title', 'Profil & Penjamin Default')

@section('content')
<div class="max-w-2xl mx-auto">
    <div class="mb-4">
        <a href="{{ route('beranda') }}" class="inline-flex items-center gap-1 text-xs sm:text-sm text-slate-500 hover:text-indigo-600">
            ← Kembali ke Beranda
        </a>
    </div>

    <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
        <div class="flex items-center gap-4 pb-5 mb-5 border-b border-slate-100">
            @if($user->foto_profil)
                <img src="{{ asset('storage/' . $user->foto_profil) }}" alt="{{ $user->nama_lengkap }}"
                     class="w-16 h-16 rounded-full object-cover border border-slate-200 shrink-0">
            @else
                <div class="w-16 h-16 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xl flex items-center justify-center shrink-0">
                    {{ strtoupper(mb_substr($user->nama_lengkap, 0, 1)) }}
                </div>
            @endif
            <div class="min-w-0">
                <h1 class="text-xl font-bold text-slate-800 truncate">{{ $user->nama_lengkap }}</h1>
                <p class="text-xs sm:text-sm text-slate-500 truncate">{{ $user->email }}</p>
                @if($user->hasProfilPenjaminLengkap())
                    <span class="inline-block mt-1 text-[11px] font-semibold bg-emerald-50 text-emerald-700 px-2.5 py-0.5 rounded-full">
                        Data Penjamin Siap Dipakai
                    </span>
                @else
                    <span class="inline-block mt-1 text-[11px] font-semibold bg-amber-50 text-amber-700 px-2.5 py-0.5 rounded-full">
                        Lengkapi Alamat & Penjamin Default untuk Pinjam Barang
                    </span>
                @endif
            </div>
        </div>

        <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Data Diri -->
            <div class="space-y-4">
                <h2 class="text-sm font-bold text-slate-800">Data Diri & Kontak</h2>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="nama_lengkap" class="block text-sm font-medium text-slate-700 mb-1">
                            Nama Lengkap <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap', $user->nama_lengkap) }}" required
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="no_wa" class="block text-sm font-medium text-slate-700 mb-1">
                            Nomor WhatsApp (Awali 62) <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="no_wa" name="no_wa" value="{{ old('no_wa', $user->no_wa) }}" required
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                <div>
                    <label for="alamat" class="block text-sm font-medium text-slate-700 mb-1">
                        Alamat Lengkap
                    </label>
                    <textarea id="alamat" name="alamat" rows="2"
                              placeholder="Contoh: Jl. Melati No. 12, RT 03/RW 02, Kec. Sukajadi"
                              class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('alamat', $user->alamat) }}</textarea>
                </div>

                <div>
                    <label for="foto_profil" class="block text-sm font-medium text-slate-700 mb-1">
                        Foto Profil (Opsional)
                    </label>
                    <input type="file" id="foto_profil" name="foto_profil" accept="image/jpeg,image/png,image/webp"
                           class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-300 rounded-xl p-1.5">
                </div>
            </div>

            <!-- Alat Penjamin Default -->
            <div class="space-y-4 pt-4 border-t border-slate-100">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Alat Penjamin Default</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Data ini otomatis terisi setiap kali Anda mengajukan peminjaman barang di komunitas mana pun.
                    </p>
                </div>

                <div>
                    <label for="jenis_jaminan_default" class="block text-sm font-medium text-slate-700 mb-1">
                        Jenis Jaminan Default
                    </label>
                    <input type="text" id="jenis_jaminan_default" name="jenis_jaminan_default"
                           value="{{ old('jenis_jaminan_default', $user->jenis_jaminan_default) }}"
                           placeholder="Contoh: KTP, KTM, SIM, atau Deposit Tunai"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <div class="flex flex-wrap gap-1.5 mt-2">
                        @foreach(['KTP', 'KTM / Kartu Pelajar', 'SIM', 'Deposit Tunai'] as $opsi)
                            <button type="button" onclick="document.getElementById('jenis_jaminan_default').value='{{ $opsi }}'"
                                    class="text-xs px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                {{ $opsi }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="keterangan_jaminan_default" class="block text-sm font-medium text-slate-700 mb-1">
                        Keterangan Jaminan Default
                    </label>
                    <input type="text" id="keterangan_jaminan_default" name="keterangan_jaminan_default"
                           value="{{ old('keterangan_jaminan_default', $user->keterangan_jaminan_default) }}"
                           placeholder="Contoh: KTP atas nama sendiri / Kartu Mahasiswa aktif"
                           class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="foto_jaminan_default" class="block text-sm font-medium text-slate-700 mb-1">
                        Foto Jaminan Default
                    </label>
                    @if($user->foto_jaminan_default)
                        <div class="mb-2">
                            <img src="{{ asset('storage/' . $user->foto_jaminan_default) }}" alt="Foto jaminan default"
                                 class="h-36 w-56 object-cover rounded-xl border border-slate-200">
                        </div>
                    @endif
                    <input type="file" id="foto_jaminan_default" name="foto_jaminan_default" accept="image/jpeg,image/png,image/webp"
                           class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-slate-300 rounded-xl p-1.5">
                    <p class="text-xs text-slate-400 mt-1">Format JPG, JPEG, PNG, atau WEBP maksimal 2 MB.</p>
                </div>
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-5 rounded-xl text-sm transition">
                    Simpan Perubahan Profil
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
