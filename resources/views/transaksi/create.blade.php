@extends('layouts.app')
@section('title', 'Ajukan Peminjaman')

@section('content')
<div class="max-w-2xl mx-auto">
    <a href="{{ route('komunitas.show', $komunitas) }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-indigo-600 mb-4">
        ← Kembali ke Katalog
    </a>

    <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
        @if($mode === 'catat')
            <h1 class="text-xl font-bold text-slate-800">Catat Peminjam Barang Saya</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 mb-5">
                Anda pemilik barang ini, jadi pencatatan langsung berstatus <strong>Disetujui</strong>. Peminjam rekan tinggal mengonfirmasi penerimaan barang.
            </p>
        @else
            <h1 class="text-xl font-bold text-slate-800">Ajukan Peminjaman Barang</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1 mb-5">
                Pengajuan akan menunggu persetujuan pemilik barang sebelum serah terima dilakukan.
            </p>
        @endif

        @if(!$profilLengkap && $mode !== 'catat')
            <div class="mb-5 p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs sm:text-sm text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <span>
                    Alamat atau penjamin default di profil Anda belum lengkap. Anda dapat melengkapinya sekarang (otomatis tersimpan ke profil) atau lewat halaman Profil.
                </span>
                <a href="{{ route('profil.edit') }}" class="font-semibold text-indigo-700 hover:underline shrink-0">
                    Buka Profil →
                </a>
            </div>
        @endif

        @if($barangTersedia->isEmpty())
            <div class="p-5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-sm text-center">
                <p class="font-medium mb-2">
                    {{ $mode === 'catat' ? 'Barang Anda yang tersedia belum ada.' : 'Saat ini belum ada barang milik rekan yang tersedia untuk dipinjam.' }}
                </p>
                <a href="{{ route('komunitas.show', $komunitas) }}" class="text-indigo-700 font-semibold hover:underline">
                    Lihat Katalog Barang
                </a>
            </div>
        @else
            @php
                $catat = $mode === 'catat';
                $tipePeminjam = old('tipe_peminjam', $catat ? 'luar' : 'anggota');
                $selectedId = old('barang_id', $selectedBarang?->barang_id);
                // Saat mencatat peminjam, data profil pemilik BUKAN data peminjam: kosongkan
                $defaultAlamat = old('alamat_peminjam', $catat ? null : $user->alamat);
                $defaultJenis = old('jenis_jaminan', $catat ? null : $user->jenis_jaminan_default);
                $defaultKet = old('keterangan_jaminan', $catat ? null : $user->keterangan_jaminan_default);
                $punyaDefaultFoto = !$catat && $user->foto_jaminan_default;
            @endphp

            <form action="{{ route('transaksi.store', $komunitas) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
                @csrf

                <!-- 1. Pilih Barang -->
                <div class="space-y-3">
                    <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">1. Barang yang Dipinjam</h2>

                    @if($selectedBarang)
                        <div class="flex items-center gap-3 p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <img src="{{ asset('storage/' . $selectedBarang->foto_barang) }}"
                                 alt="{{ $selectedBarang->nama_barang }}"
                                 class="w-16 h-16 object-cover rounded-lg border border-slate-200 shrink-0">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-slate-800 truncate">{{ $selectedBarang->nama_barang }}</p>
                                <p class="text-xs text-slate-500">Pemilik: {{ $selectedBarang->pemilik->nama_lengkap ?? '-' }}</p>
                            </div>
                        </div>
                    @endif

                    <div>
                        <label for="barang_id" class="block text-sm font-medium text-slate-700 mb-1">
                            Pilih Barang Tersedia <span class="text-rose-500">*</span>
                        </label>
                        <select id="barang_id" name="barang_id" required
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            <option value="">-- Pilih barang --</option>
                            @foreach($barangTersedia as $item)
                                <option value="{{ $item->barang_id }}" {{ (string) $selectedId === (string) $item->barang_id ? 'selected' : '' }}>
                                    {{ $item->nama_barang }} (Pemilik: {{ $item->pemilik->nama_lengkap ?? '-' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- 2. Data Peminjam -->
                <div class="space-y-3">
                    <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">2. Identitas &amp; Alamat Peminjam</h2>

                    @if($bisaCatatLuar)
                        <div class="grid grid-cols-2 gap-2.5">
                            <label class="cursor-pointer">
                                <input type="radio" name="tipe_peminjam" value="anggota" class="sr-only peer"
                                       {{ $tipePeminjam === 'anggota' ? 'checked' : '' }}
                                       onchange="toggleTipePeminjam('anggota')">
                                <div class="text-center py-2.5 px-3 rounded-xl border border-slate-300 text-xs sm:text-sm font-medium text-slate-600 peer-checked:bg-indigo-50 peer-checked:border-indigo-600 peer-checked:text-indigo-700 transition">
                                    Rekan di Komunitas
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="tipe_peminjam" value="luar" class="sr-only peer"
                                       {{ $tipePeminjam === 'luar' ? 'checked' : '' }}
                                       onchange="toggleTipePeminjam('luar')">
                                <div class="text-center py-2.5 px-3 rounded-xl border border-slate-300 text-xs sm:text-sm font-medium text-slate-600 peer-checked:bg-indigo-50 peer-checked:border-indigo-600 peer-checked:text-indigo-700 transition">
                                    Pihak Luar Komunitas
                                </div>
                            </label>
                        </div>
                    @else
                        <input type="hidden" name="tipe_peminjam" value="anggota">
                    @endif

                    <div id="section_peminjam_anggota" class="{{ $tipePeminjam === 'anggota' ? '' : 'hidden' }}">
                        <label for="peminjam_id" class="block text-sm font-medium text-slate-700 mb-1">
                            Peminjam
                        </label>
                        <select id="peminjam_id" name="peminjam_id"
                                class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            @foreach($anggotaKomunitas as $rekan)
                                <option value="{{ $rekan->user_id }}"
                                    {{ (string) old('peminjam_id', $user->user_id) === (string) $rekan->user_id ? 'selected' : '' }}>
                                    {{ $rekan->nama_lengkap }}{{ (int) $rekan->user_id === (int) $user->user_id ? ' (Saya)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if($bisaCatatLuar)
                        <div id="section_peminjam_luar" class="space-y-3 {{ $tipePeminjam === 'luar' ? '' : 'hidden' }}">
                            <div>
                                <label for="nama_peminjam_luar" class="block text-sm font-medium text-slate-700 mb-1">
                                    Nama Peminjam Pihak Luar <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" id="nama_peminjam_luar" name="nama_peminjam_luar" value="{{ old('nama_peminjam_luar') }}"
                                       placeholder="Contoh: Budi Santoso"
                                       class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>

                            <div>
                                <label for="no_wa_luar" class="block text-sm font-medium text-slate-700 mb-1">
                                    Nomor WhatsApp Peminjam (Awali 62) <span class="text-rose-500">*</span>
                                </label>
                                <input type="text" id="no_wa_luar" name="no_wa_luar" value="{{ old('no_wa_luar') }}"
                                       placeholder="6281234567890"
                                       class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                            </div>
                        </div>
                    @endif

                    <div>
                        <label for="alamat_peminjam" class="block text-sm font-medium text-slate-700 mb-1">
                            Alamat Peminjam <span class="text-rose-500">*</span>
                        </label>
                        <textarea id="alamat_peminjam" name="alamat_peminjam" rows="2" required
                                  placeholder="Alamat tempat tinggal / kos peminjam..."
                                  class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ $defaultAlamat }}</textarea>
                    </div>
                </div>

                <!-- 3. Jadwal Peminjaman -->
                <div class="space-y-3">
                    <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">3. Jadwal Peminjaman</h2>
                    <div class="grid sm:grid-cols-2 gap-3">
                        <div>
                            <label for="tanggal_pinjam" class="block text-sm font-medium text-slate-700 mb-1">
                                Tanggal Pinjam <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" id="tanggal_pinjam" name="tanggal_pinjam"
                                   value="{{ old('tanggal_pinjam', date('Y-m-d')) }}" required
                                   class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        <div>
                            <label for="estimasi_kembali" class="block text-sm font-medium text-slate-700 mb-1">
                                Estimasi Kembali <span class="text-rose-500">*</span>
                            </label>
                            <input type="date" id="estimasi_kembali" name="estimasi_kembali"
                                   value="{{ old('estimasi_kembali', date('Y-m-d', strtotime('+3 days'))) }}" required
                                   class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>
                    </div>
                </div>

                <!-- 4. Jaminan Wajib -->
                <div class="space-y-3">
                    <h2 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2">4. Jaminan Peminjaman (Wajib)</h2>

                    <div>
                        <label for="jenis_jaminan" class="block text-sm font-medium text-slate-700 mb-1">
                            Jenis Jaminan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="jenis_jaminan" name="jenis_jaminan" value="{{ $defaultJenis }}"
                               placeholder="Contoh: KTP, KTM, SIM, atau Deposit Tunai" required
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            @foreach(['KTP', 'KTM / Kartu Pelajar', 'SIM', 'Deposit Tunai'] as $opsi)
                                <button type="button" onclick="document.getElementById('jenis_jaminan').value='{{ $opsi }}'"
                                        class="text-xs px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 transition">
                                    {{ $opsi }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label for="keterangan_jaminan" class="block text-sm font-medium text-slate-700 mb-1">
                            Keterangan Jaminan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="keterangan_jaminan" name="keterangan_jaminan" value="{{ $defaultKet }}"
                               placeholder="Contoh: KTP atas nama peminjam / Deposit Rp50.000" required
                               class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="foto_jaminan" class="block text-sm font-medium text-slate-700 mb-1">
                            Foto Jaminan {!! $punyaDefaultFoto ? '(Opsional jika pakai default profil)' : '<span class="text-rose-500">*</span>' !!}
                        </label>

                        @if($punyaDefaultFoto)
                            <div id="default_jaminan_box" class="mb-2 p-2.5 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center gap-3">
                                <img src="{{ asset('storage/' . $user->foto_jaminan_default) }}" alt="Jaminan default profil"
                                     class="w-16 h-12 object-cover rounded-lg border border-emerald-300 shrink-0">
                                <p class="text-xs text-emerald-800">
                                    Menggunakan foto jaminan default dari profil Anda. Unggah file baru jika ingin memakai jaminan lain.
                                </p>
                            </div>
                        @endif

                        <input type="file" id="foto_jaminan" name="foto_jaminan" accept="image/jpeg,image/png,image/webp"
                               {{ $punyaDefaultFoto ? '' : 'required' }}
                               onchange="previewJaminan(this)"
                               class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-slate-300 rounded-xl p-1.5">

                        <div id="preview_jaminan_wrapper" class="hidden mt-3">
                            <img id="preview_jaminan" src="#" alt="Pratinjau foto jaminan"
                                 class="w-full max-h-56 object-cover rounded-xl border border-slate-200">
                        </div>
                    </div>
                </div>

                <div class="pt-2 flex flex-col-reverse sm:flex-row gap-2.5">
                    <a href="{{ route('komunitas.show', $komunitas) }}"
                       class="w-full sm:w-auto text-center px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50 transition">
                        Batal
                    </a>
                    <button type="submit"
                            class="w-full sm:flex-1 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-5 rounded-xl text-sm transition">
                        {{ $catat ? 'Catat Peminjaman' : 'Kirim Pengajuan Peminjaman' }}
                    </button>
                </div>
            </form>
        @endif
    </div>
</div>

<script>
const hasDefaultJaminanFoto = {{ $mode !== 'catat' && $user->foto_jaminan_default ? 'true' : 'false' }};

function toggleTipePeminjam(tipe) {
    const secAnggota = document.getElementById('section_peminjam_anggota');
    const secLuar = document.getElementById('section_peminjam_luar');
    const inputNamaLuar = document.getElementById('nama_peminjam_luar');
    const inputWaLuar = document.getElementById('no_wa_luar');
    const fotoJaminan = document.getElementById('foto_jaminan');
    const defaultBox = document.getElementById('default_jaminan_box');

    if (tipe === 'anggota') {
        secAnggota.classList.remove('hidden');
        if (secLuar) secLuar.classList.add('hidden');
        if (inputNamaLuar) inputNamaLuar.required = false;
        if (inputWaLuar) inputWaLuar.required = false;
        if (fotoJaminan) fotoJaminan.required = !hasDefaultJaminanFoto;
        if (defaultBox) defaultBox.classList.remove('hidden');
    } else {
        secAnggota.classList.add('hidden');
        if (secLuar) secLuar.classList.remove('hidden');
        if (inputNamaLuar) inputNamaLuar.required = true;
        if (inputWaLuar) inputWaLuar.required = true;
        if (fotoJaminan) fotoJaminan.required = true;
        if (defaultBox) defaultBox.classList.add('hidden');
    }
}

function previewJaminan(input) {
    const wrapper = document.getElementById('preview_jaminan_wrapper');
    const img = document.getElementById('preview_jaminan');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            img.src = e.target.result;
            wrapper.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const checked = document.querySelector('input[name="tipe_peminjam"]:checked');
    if (checked) {
        toggleTipePeminjam(checked.value);
    }
});
</script>
@endsection
