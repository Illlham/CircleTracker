<?php

namespace Database\Seeders;

use App\Models\Komunitas;
use App\Models\KomunitasUser;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pengurus = User::updateOrCreate(
            ['email' => 'admin@circletracker.test'],
            [
                'nama_lengkap' => 'Raka Pratama',
                'no_wa'        => '6281234567890',
                'password'     => 'password123',
                'alamat'       => 'Jl. Teknik Informatika No. 10',
                'status_akun'  => 'aktif',
            ]
        );

        $anggota = User::updateOrCreate(
            ['email' => 'anggota@circletracker.test'],
            [
                'nama_lengkap' => 'Budi Santoso',
                'no_wa'        => '6289876543210',
                'password'     => 'password123',
                'alamat'       => 'Jl. Kampus Raya No. 22',
                'status_akun'  => 'aktif',
            ]
        );

        $komunitas = Komunitas::updateOrCreate(
            ['kode_undangan' => 'DEFAULT2026'],
            [
                'pembuat_id'     => $pengurus->user_id,
                'nama_komunitas' => 'Komunitas Mahasiswa Teknik Informatika',
                'deskripsi'      => 'Berbagi buku, modul praktikum, dan alat elektronik antar mahasiswa secara tertib.',
                'visibilitas'    => 'publik',
            ]
        );

        KomunitasUser::updateOrCreate(
            ['komunitas_id' => $komunitas->komunitas_id, 'user_id' => $pengurus->user_id],
            ['role' => 'admin', 'status_tawaran_admin' => 'none', 'status_anggota' => 'aktif']
        );

        KomunitasUser::updateOrCreate(
            ['komunitas_id' => $komunitas->komunitas_id, 'user_id' => $anggota->user_id],
            ['role' => 'anggota', 'status_tawaran_admin' => 'none', 'status_anggota' => 'aktif']
        );
    }
}
