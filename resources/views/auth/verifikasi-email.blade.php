@extends('layouts.app')
@section('title', 'Verifikasi Email')

@section('content')
<div class="max-w-md mx-auto mt-6 sm:mt-12">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 text-center">
        <div class="w-14 h-14 mx-auto mb-4 rounded-full bg-indigo-50 flex items-center justify-center">
            <svg class="w-7 h-7 text-indigo-600" fill="none" stroke="currentColor" stroke-width="1.8"
                 stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M3 7l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/>
            </svg>
        </div>

        <h1 class="text-xl font-bold text-slate-800">Cek email Anda</h1>
        <p class="text-sm text-slate-500 mt-2">
            Kami mengirim tautan verifikasi ke
            <span class="font-semibold text-slate-700">{{ Auth::user()->email }}</span>.
            Klik tautan itu untuk mengaktifkan akun Anda.
        </p>

        <form action="{{ route('verification.send') }}" method="POST" class="mt-6">
            @csrf
            <button type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm transition">
                Kirim Ulang Tautan Verifikasi
            </button>
        </form>

        <p class="text-xs text-slate-400 mt-4">
            Belum masuk juga? Periksa folder spam, atau pastikan alamat email di atas sudah benar.
        </p>

        <form action="{{ route('logout') }}" method="POST" class="mt-5 pt-5 border-t border-slate-100">
            @csrf
            <button type="submit" class="text-xs font-medium text-slate-500 hover:text-indigo-600">
                Keluar dan gunakan akun lain
            </button>
        </form>
    </div>
</div>
@endsection