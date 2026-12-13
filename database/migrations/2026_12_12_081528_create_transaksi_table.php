<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transaksi', function (Blueprint $table) {
            $table->id('transaksi_id');
            $table->foreignId('barang_id')
                  ->constrained('barang', 'barang_id')
                  ->cascadeOnDelete();
            $table->foreignId('peminjam_id')
                  ->nullable()
                  ->constrained('users', 'user_id')
                  ->nullOnDelete();
            $table->string('nama_peminjam_luar')->nullable();
            $table->string('no_wa_luar', 20)->nullable();
            $table->text('alamat_peminjam');
            $table->string('jenis_jaminan');
            $table->string('keterangan_jaminan');
            $table->string('foto_jaminan');
            $table->enum('status_jaminan', ['ditahan', 'dikembalikan'])->default('ditahan');
            $table->date('tanggal_pinjam');
            $table->date('estimasi_kembali');
            $table->date('tanggal_kembali')->nullable();
            $table->enum('status_transaksi', ['diajukan', 'disetujui', 'diterima', 'dikembalikan', 'ditolak'])->default('diajukan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi');
    }
};
