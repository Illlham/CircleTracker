<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    protected $table = 'transaksi';
    protected $primaryKey = 'transaksi_id';

    protected $fillable = [
        'barang_id',
        'peminjam_id',
        'nama_peminjam_luar',
        'no_wa_luar',
        'alamat_peminjam',
        'jenis_jaminan',
        'keterangan_jaminan',
        'foto_jaminan',
        'status_jaminan',
        'tanggal_pinjam',
        'estimasi_kembali',
        'tanggal_kembali',
        'status_transaksi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pinjam'   => 'date',
            'estimasi_kembali' => 'date',
            'tanggal_kembali'  => 'date',
        ];
    }

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id', 'barang_id');
    }

    public function peminjam()
    {
        return $this->belongsTo(User::class, 'peminjam_id', 'user_id');
    }

    public function namaPeminjam(): string
    {
        return $this->peminjam?->nama_lengkap ?? ($this->nama_peminjam_luar ?: '-');
    }

    public function noWaPeminjam(): ?string
    {
        return $this->peminjam?->no_wa ?? $this->no_wa_luar;
    }

    public function labelStatus(): string
    {
        return match ($this->status_transaksi) {
            'diajukan'     => 'Diajukan',
            'disetujui'    => 'Disetujui Pemilik',
            'diterima'     => 'Diterima Peminjam',
            'dikembalikan' => 'Dikembalikan',
            'ditolak'      => 'Ditolak',
            default        => ucfirst($this->status_transaksi),
        };
    }

    public function tahapNomor(): int
    {
        return match ($this->status_transaksi) {
            'diajukan'     => 1,
            'disetujui'    => 2,
            'diterima'     => 3,
            'dikembalikan' => 4,
            default        => 0,
        };
    }

    public function whatsappUrl(?string $pesanKustom = null): ?string
    {
        $raw = $this->noWaPeminjam();
        if (!$raw) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);
        if (!$digits) {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        $pesan = $pesanKustom ?? sprintf(
            "Halo %s, pengingat peminjaman barang \"%s\" di CircleTracker (estimasi kembali: %s). Terima kasih.",
            $this->namaPeminjam(),
            $this->barang?->nama_barang ?? 'barang komunitas',
            $this->estimasi_kembali?->format('d M Y') ?? '-'
        );

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($pesan);
    }
}
