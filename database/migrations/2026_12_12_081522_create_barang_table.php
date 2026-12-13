<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('barang', function (Blueprint $table) {
            $table->id('barang_id');
            $table->foreignId('pemilik_id')
                  ->constrained('users', 'user_id')
                  ->cascadeOnDelete();
            $table->foreignId('komunitas_id')
                  ->constrained('komunitas', 'komunitas_id')
                  ->cascadeOnDelete();
            $table->string('nama_barang');
            $table->text('deskripsi')->nullable();
            $table->string('foto_barang');
            $table->enum('status_barang', ['tersedia', 'dipinjam'])->default('tersedia');
            $table->enum('status_persetujuan', ['pending', 'disetujui', 'ditolak'])->default('pending');
            $table->string('catatan_admin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang');
    }
};
