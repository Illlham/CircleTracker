@extends('layouts.app')
@section('title', 'Atur Ulang Kata Sandi')

@section('content')
<div class="max-w-md mx-auto mt-8 bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
    <div class="text-center mb-6">
        <h1 class="text-2xl font-bold text-indigo-700">Kata Sandi Baru</h1>
        <p class="text-sm text-slate-500 mt-1">Buat kata sandi baru untuk akun Anda (minimal 8 karakter).</p>
    </div>

    <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email', $email) }}" required readonly
                   class="w-full px-3 py-2 border border-slate-200 bg-slate-50 text-slate-600 rounded-lg">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi Baru</label>
            <input type="password" name="password" required minlength="8" autofocus autocomplete="new-password"
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Ulangi Kata Sandi Baru</label>
            <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500">
        </div>

        <button type="submit"
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 rounded-lg transition">
            Simpan Kata Sandi Baru
        </button>
    </form>
</div>
@endsection
