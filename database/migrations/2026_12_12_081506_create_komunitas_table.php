<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('komunitas', function (Blueprint $table) {
            $table->id('komunitas_id');
            $table->foreignId('pembuat_id')
                  ->nullable()
                  ->constrained('users', 'user_id')
                  ->nullOnDelete();
            $table->string('nama_komunitas');
            $table->string('kode_undangan', 20)->unique();
            $table->text('deskripsi')->nullable();
            $table->enum('visibilitas', ['publik', 'privat'])->default('publik');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('komunitas');
    }
};
