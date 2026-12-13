<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    protected $table = 'barang';
    protected $primaryKey = 'barang_id';

    protected $fillable = [
        'pemilik_id',
        'komunitas_id',
        'nama_barang',
        'deskripsi',
        'foto_barang',
        'status_barang',
        'status_persetujuan',
        'catatan_admin',
    ];

    public function pemilik()
    {
        return $this->belongsTo(User::class, 'pemilik_id', 'user_id');
    }

    public function komunitas()
    {
        return $this->belongsTo(Komunitas::class, 'komunitas_id', 'komunitas_id');
    }

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'barang_id', 'barang_id');
    }

    public function transaksiAktif()
    {
        return $this->hasOne(Transaksi::class, 'barang_id', 'barang_id')
            ->whereIn('status_transaksi', ['diajukan', 'disetujui', 'diterima'])
            ->latest('transaksi_id');
    }

    public function scopeUntukKatalog($query, int $komunitasId, array $filters = [], ?int $userId = null)
    {
        $query->with(['pemilik', 'transaksiAktif.peminjam'])
            ->where('komunitas_id', $komunitasId)
            ->where('status_persetujuan', 'disetujui');

        if (!empty($filters['q'])) {
            $search = trim($filters['q']);
            $query->where(function ($q) use ($search) {
                $q->where('nama_barang', 'like', "%{$search}%")
                  ->orWhere('deskripsi', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status']) && in_array($filters['status'], ['tersedia', 'dipinjam'], true)) {
            $query->where('status_barang', $filters['status']);
        }

        if (!empty($filters['milik_saya']) && $userId) {
            $query->where('pemilik_id', $userId);
        }

        return $query->latest('barang_id');
    }
}
