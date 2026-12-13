<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('laporan_komunitas', function (Blueprint $table) {
            $table->id('laporan_id');
            $table->foreignId('komunitas_id')
                  ->constrained('komunitas', 'komunitas_id')
                  ->cascadeOnDelete();
            $table->foreignId('pelapor_id')
                  ->constrained('users', 'user_id')
                  ->cascadeOnDelete();
            $table->foreignId('barang_id')
                  ->nullable()
                  ->constrained('barang', 'barang_id')
                  ->nullOnDelete();
            $table->foreignId('terlapor_id')
                  ->nullable()
                  ->constrained('users', 'user_id')
                  ->nullOnDelete();
            $table->string('judul_laporan');
            $table->text('deskripsi_masalah');
            $table->string('bukti_foto')->nullable();
            $table->enum('status_laporan', ['baru', 'ditinjau', 'selesai'])->default('baru');
            $table->text('tanggapan_admin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_komunitas');
    }
};
