<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
    Schema::table('users', function (Blueprint $table) {
    $table->timestamp('email_verified_at')->nullable()->after('email');
    $table->timestamp('no_wa_verified_at')->nullable()->after('no_wa'); // dipakai tingkat 3
});

// Akun lama dianggap sudah terverifikasi, supaya tidak terkunci
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }

    
};
\Illuminate\Support\Facades\DB::table('users')->update(['email_verified_at' => now()]);