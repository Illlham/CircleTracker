@extends('layouts.app')
@section('title', 'Lupa Kata Sandi')

@section('content')
<div class="max-w-md mx-auto mt-8 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
    <div class="text-center mb-6">
        <h1 class="text-2xl font-bold text-indigo-700">Lupa Kata Sandi?</h1>
        <p class="text-sm text-slate-500 mt-1">
            Masukkan email akun Anda. Kami akan mengirim tautan untuk membuat kata sandi baru.
        </p>
    </div>

    <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <button type="submit"
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 rounded-lg transition">
            Kirim Tautan Reset
        </button>
    </form>

    <p class="text-center text-sm text-slate-600 mt-5">
        <a href="{{ route('login') }}" class="text-indigo-600 font-semibold hover:underline">← Kembali ke halaman masuk</a>
    </p>
</div>
@endsection
