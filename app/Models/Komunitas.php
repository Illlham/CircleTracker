<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Komunitas extends Model
{
    protected $table = 'komunitas';
    protected $primaryKey = 'komunitas_id';

    protected $fillable = [
        'pembuat_id',
        'nama_komunitas',
        'kode_undangan',
        'deskripsi',
        'visibilitas',
    ];

    public function pembuat()
    {
        return $this->belongsTo(User::class, 'pembuat_id', 'user_id');
    }

    public function anggota()
    {
        return $this->belongsToMany(User::class, 'komunitas_user', 'komunitas_id', 'user_id')
            ->using(KomunitasUser::class)
            ->withPivot(['id', 'role', 'status_tawaran_admin', 'status_anggota'])
            ->withTimestamps();
    }

    public function anggotaAktif()
    {
        return $this->anggota()
            ->wherePivot('status_anggota', 'aktif')
            ->where('users.status_akun', 'aktif');
    }

    public function keanggotaan()
    {
        return $this->hasMany(KomunitasUser::class, 'komunitas_id', 'komunitas_id');
    }

    public function barang()
    {
        return $this->hasMany(Barang::class, 'komunitas_id', 'komunitas_id');
    }

    public function barangDisetujui()
    {
        return $this->barang()->where('status_persetujuan', 'disetujui');
    }

    public function laporan()
    {
        return $this->hasMany(LaporanKomunitas::class, 'komunitas_id', 'komunitas_id');
    }
}
