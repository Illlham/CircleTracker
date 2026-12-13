<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LaporanKomunitas extends Model
{
    protected $table = 'laporan_komunitas';
    protected $primaryKey = 'laporan_id';

    protected $fillable = [
        'komunitas_id',
        'pelapor_id',
        'barang_id',
        'terlapor_id',
        'judul_laporan',
        'deskripsi_masalah',
        'bukti_foto',
        'status_laporan',
        'tanggapan_admin',
    ];

    public function komunitas()
    {
        return $this->belongsTo(Komunitas::class, 'komunitas_id', 'komunitas_id');
    }

    public function pelapor()
    {
        return $this->belongsTo(User::class, 'pelapor_id', 'user_id');
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id', 'barang_id');
    }

    public function terlapor()
    {
        return $this->belongsTo(User::class, 'terlapor_id', 'user_id');
    }
}
