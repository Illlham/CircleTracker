<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;





class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable;

  
    protected $table = 'users';
    protected $primaryKey = 'user_id';

    protected $fillable = [
        'nama_lengkap',
        'email',
        'no_wa',
        'password',
        'foto_profil',
        'alamat',
        'jenis_jaminan_default',
        'keterangan_jaminan_default',
        'foto_jaminan_default',
        'status_akun',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password'          => 'hashed',
            'email_verified_at' => 'datetime',
            'no_wa_verified_at' => 'datetime',
        ];
    }

    public function komunitasDibuat()
    {
        return $this->hasMany(Komunitas::class, 'pembuat_id', 'user_id');
    }

    public function komunitas()
    {
        return $this->belongsToMany(Komunitas::class, 'komunitas_user', 'user_id', 'komunitas_id')
            ->using(KomunitasUser::class)
            ->withPivot(['id', 'role', 'status_tawaran_admin', 'status_anggota'])
            ->withTimestamps();
    }

    public function komunitasAktif()
    {
        return $this->komunitas()->wherePivot('status_anggota', 'aktif');
    }

    public function komunitasPending()
    {
        return $this->komunitas()->wherePivot('status_anggota', 'pending');
    }

    public function keanggotaan()
    {
        return $this->hasMany(KomunitasUser::class, 'user_id', 'user_id');
    }

    public function barangDimiliki()
    {
        return $this->hasMany(Barang::class, 'pemilik_id', 'user_id');
    }

    public function transaksiPinjaman()
    {
        return $this->hasMany(Transaksi::class, 'peminjam_id', 'user_id');
    }

    public function laporanDibuat()
    {
        return $this->hasMany(LaporanKomunitas::class, 'pelapor_id', 'user_id');
    }

    public function keanggotaanDi(Komunitas|int $komunitas): ?KomunitasUser
    {
        $komunitasId = $komunitas instanceof Komunitas ? $komunitas->komunitas_id : $komunitas;

        return $this->keanggotaan()
            ->where('komunitas_id', $komunitasId)
            ->first();
    }

    public function isAktifDi(Komunitas|int $komunitas): bool
    {
        $pivot = $this->keanggotaanDi($komunitas);

        return $pivot !== null && $pivot->status_anggota === 'aktif';
    }

    public function isAdminDi(Komunitas|int $komunitas): bool
    {
        $pivot = $this->keanggotaanDi($komunitas);

        return $pivot !== null
            && $pivot->status_anggota === 'aktif'
            && $pivot->role === 'admin';
    }

    public function hasProfilPenjaminLengkap(): bool
    {
        return !empty($this->alamat)
            && !empty($this->jenis_jaminan_default)
            && !empty($this->foto_jaminan_default);
    }
}
