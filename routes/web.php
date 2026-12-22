<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\KomunitasController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('beranda')
        : redirect()->route('login');
});

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');

    // Lupa & atur ulang kata sandi
    Route::get('/lupa-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Verifikasi email (belum membutuhkan middleware 'verified')
    Route::get('/email/verifikasi', function (Request $request) {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('beranda')
            : view('auth.verifikasi-email');
    })->name('verification.notice');

    Route::get('/email/verifikasi/{id}/{hash}', function (EmailVerificationRequest $request) {
        $request->fulfill();

        return redirect()->route('beranda')->with('success', 'Email berhasil diverifikasi.');
    })->middleware('signed')->name('verification.verify');

    Route::post('/email/verifikasi/kirim-ulang', function (Request $request) {
        $request->user()->sendEmailVerificationNotification();

        return back()->with('success', 'Tautan verifikasi sudah dikirim ulang.');
    })->middleware('throttle:3,1')->name('verification.send');

    // Profil & Penjamin Default
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profil.update');

    // Seluruh fitur aplikasi hanya untuk akun yang emailnya sudah terverifikasi
    Route::middleware('verified')->group(function () {
        // Beranda Multi-Komunitas
        Route::get('/beranda', [KomunitasController::class, 'beranda'])->name('beranda');
        Route::get('/lobby', fn() => redirect()->route('beranda'))->name('lobby');
        Route::post('/komunitas/buat', [KomunitasController::class, 'store'])->name('komunitas.store');
        Route::post('/komunitas/gabung', [KomunitasController::class, 'join'])->name('komunitas.join');
        Route::post('/komunitas/{komunitas}/ajukan', [KomunitasController::class, 'ajukanGabung'])->name('komunitas.ajukan');

        // Ruang Komunitas (dapat diakses semua anggota aktif di komunitas terkait)
        Route::middleware('role')->prefix('komunitas/{komunitas}')->group(function () {
            Route::get('/', [KomunitasController::class, 'show'])->name('komunitas.show');
            Route::post('/tawaran/terima', [KomunitasController::class, 'terimaTawaran'])->name('komunitas.tawaran.terima');
            Route::post('/tawaran/tolak', [KomunitasController::class, 'tolakTawaran'])->name('komunitas.tawaran.tolak');

            // Katalog Barang dalam Komunitas
            Route::get('/barang', [BarangController::class, 'index'])->name('barang.index');
            Route::get('/barang-saya', [BarangController::class, 'saya'])->name('barang.saya');
            Route::get('/barang/tambah', [BarangController::class, 'create'])->name('barang.create');
            Route::post('/barang', [BarangController::class, 'store'])->name('barang.store');
            Route::get('/barang/{barang}', [BarangController::class, 'show'])->name('barang.show');
            Route::get('/barang/{barang}/edit', [BarangController::class, 'edit'])->name('barang.edit');
            Route::put('/barang/{barang}', [BarangController::class, 'update'])->name('barang.update');
            Route::delete('/barang/{barang}', [BarangController::class, 'destroy'])->name('barang.destroy');

            // Transaksi Peminjaman 4 Tahap & Jaminan Wajib
            Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
            Route::get('/transaksi/pinjam/{barang?}', [TransaksiController::class, 'create'])->name('transaksi.create');
            Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
            Route::post('/transaksi/{transaksi}/setujui', [TransaksiController::class, 'setujui'])->name('transaksi.setujui');
            Route::post('/transaksi/{transaksi}/tolak', [TransaksiController::class, 'tolak'])->name('transaksi.tolak');
            Route::post('/transaksi/{transaksi}/terima', [TransaksiController::class, 'terima'])->name('transaksi.terima');
            Route::post('/transaksi/{transaksi}/kembalikan', [TransaksiController::class, 'kembalikan'])->name('transaksi.kembalikan');

            // Pelaporan Masalah Komunitas
            Route::post('/laporan', [LaporanController::class, 'store'])->name('laporan.store');

            // Kelola Komunitas (khusus pengurus di komunitas ini)
            Route::middleware('role:admin')->group(function () {
                Route::get('/kelola', [KomunitasController::class, 'kelola'])->name('komunitas.kelola');
                Route::patch('/kelola/visibilitas', [KomunitasController::class, 'updateVisibilitas'])->name('komunitas.visibilitas.update');
                Route::post('/kelola/permintaan/{member}/terima', [KomunitasController::class, 'terimaPermintaan'])->name('komunitas.permintaan.terima');
                Route::post('/kelola/permintaan/{member}/tolak', [KomunitasController::class, 'tolakPermintaan'])->name('komunitas.permintaan.tolak');
                Route::post('/kelola/tawaran/{member}', [KomunitasController::class, 'kirimTawaran'])->name('komunitas.tawaran.kirim');
                Route::post('/kelola/keluarkan/{member}', [KomunitasController::class, 'keluarkanAnggota'])->name('komunitas.anggota.keluarkan');
                Route::post('/kelola/barang/{barang}/setujui', [KomunitasController::class, 'setujuiBarang'])->name('komunitas.barang.setujui');
                Route::post('/kelola/barang/{barang}/tolak', [KomunitasController::class, 'tolakBarang'])->name('komunitas.barang.tolak');
                Route::delete('/kelola/barang/{barang}', [KomunitasController::class, 'hapusBarangPengurus'])->name('komunitas.barang.hapus');
                Route::patch('/kelola/laporan/{laporan}', [LaporanController::class, 'update'])->name('laporan.update');
            });
        });
    });
});
