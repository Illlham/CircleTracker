@extends('layouts.app')
@section('title', 'Tambah Barang')

@section('content')
<div class="max-w-xl mx-auto">
    <a href="{{ route('komunitas.show', $komunitas) }}" class="inline-flex items-center gap-1 text-sm text-slate-500 hover:text-indigo-600 mb-4">
        ← Kembali ke Katalog
    </a>

    <div class="bg-white p-5 sm:p-6 rounded-2xl border border-slate-200 shadow-sm">
        <h1 class="text-xl font-bold text-slate-800">Tambah Barang ke Katalog</h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1 mb-5">
            Unggah foto fisik barang agar rekan komunitas dapat melihat kondisi barang sebelum meminjam.
            @if(!($isPengurus ?? false))
                Barang yang diajukan akan ditinjau pengelola sebelum tampil di katalog umum.
            @endif
        </p>

        <form action="{{ route('barang.store', $komunitas) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div>
                <label for="nama_barang" class="block text-sm font-medium text-slate-700 mb-1">
                    Nama Barang <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="nama_barang" name="nama_barang" value="{{ old('nama_barang') }}"
                       placeholder="Contoh: Kamera Mirrorless Sony A6000" required
                       class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label for="deskripsi" class="block text-sm font-medium text-slate-700 mb-1">
                    Deskripsi & Kelengkapan (Opsional)
                </label>
                <textarea id="deskripsi" name="deskripsi" rows="3"
                          placeholder="Contoh: Kondisi mulus, termasuk lensa kit, baterai cadangan, dan tas kamera."
                          class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">{{ old('deskripsi') }}</textarea>
            </div>

            <div>
                <label for="foto_barang" class="block text-sm font-medium text-slate-700 mb-1">
                    Foto Fisik Barang <span class="text-rose-500">*</span>
                </label>
                <input type="file" id="foto_barang" name="foto_barang" accept="image/jpeg,image/png,image/webp" required
                       onchange="previewImage(this, 'preview_barang')"
                       class="w-full text-sm text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 border border-slate-300 rounded-xl p-1.5">
                <p class="text-xs text-slate-400 mt-1">Wajib diisi. Format JPG, JPEG, PNG, atau WEBP maksimal 2 MB.</p>

                <div id="preview_barang_wrapper" class="hidden mt-3">
                    <img id="preview_barang" src="#" alt="Pratinjau foto barang"
                         class="w-full max-h-56 object-cover rounded-xl border border-slate-200">
                </div>
            </div>

            <div class="pt-2 flex flex-col-reverse sm:flex-row gap-2.5">
                <a href="{{ route('komunitas.show', $komunitas) }}"
                   class="w-full sm:w-auto text-center px-5 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-sm font-medium hover:bg-slate-50 transition">
                    Batal
                </a>
                <button type="submit"
                        class="w-full sm:flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 px-5 rounded-xl text-sm transition">
                    Simpan Barang
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function previewImage(input, imgId) {
    const wrapper = document.getElementById(imgId + '_wrapper');
    const img = document.getElementById(imgId);
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            img.src = e.target.result;
            wrapper.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endsection
