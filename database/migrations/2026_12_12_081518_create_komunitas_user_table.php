<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('komunitas_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('komunitas_id')
                  ->constrained('komunitas', 'komunitas_id')
                  ->cascadeOnDelete();
            $table->foreignId('user_id')
                  ->constrained('users', 'user_id')
                  ->cascadeOnDelete();
            $table->enum('role', ['admin', 'anggota'])->default('anggota');
            $table->enum('status_anggota', ['pending', 'aktif', 'ditolak', 'dikeluarkan'])->default('pending');
            $table->enum('status_tawaran_admin', ['none', 'pending'])->default('none');
            $table->timestamps();

            $table->unique(['komunitas_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komunitas_user');
    }
};
