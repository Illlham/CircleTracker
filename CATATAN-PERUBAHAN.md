# Catatan Perubahan (review & perbaikan tampilan)

Belum dijalankan/diuji (PHP tidak tersedia saat review). Jalankan `php artisan test` dan cek manual sebelum dipakai.

## Tampilan
- `layouts/app.blade.php`: navigasi baru (ikon, menu bawah di ponsel, tautan lewati-ke-konten), pesan sukses hilang otomatis + bisa ditutup, pesan error dirangkum, dialog konfirmasi sendiri, tombol kirim otomatis nonaktif saat diproses (cegah klik ganda).
- `transaksi/_card.blade.php`: lencana "Terlambat N hari / Jatuh tempo hari ini / N hari lagi", petunjuk "langkah berikutnya" sesuai peran, kartu yang butuh tindakan Anda diberi penanda, konfirmasi untuk Tolak / Diterima / Dikembalikan.

## Keamanan & logika
- Stored XSS: `onsubmit="return confirm('{{ nama }}')"` diganti `data-confirm` (barang/show, komunitas/show, komunitas/kelola).
- Privasi: alamat, no. WA, keterangan & foto jaminan hanya tampil untuk pemilik barang, peminjam, dan pengurus (sebelumnya tampil ke semua anggota). No. WA juga dihapus dari dropdown peminjam.
- `TransaksiController`: anggota biasa tidak bisa lagi membuat pinjaman atas nama anggota lain (sebelumnya foto jaminan default orang lain ikut tersalin).
- Rate limit login/daftar (10 percobaan/menit), password minimal 8 karakter.
- Zona waktu default `Asia/Jakarta`, locale `id` (tanggal pengembalian sebelumnya memakai UTC).
- Kartu transaksi tidak lagi menjalankan 1 query per kartu untuk cek pengurus.

## Belum diubah (saran)
- Foto jaminan masih di disk `public` (URL langsung bisa dibuka siapa pun yang tahu alamatnya). Sebaiknya simpan di disk privat dan tampilkan lewat route yang mengecek hak akses.
- Layout memakai Tailwind CDN; proyek sebenarnya sudah punya Vite + Tailwind 4. Untuk produksi pindah ke `@vite`.
- `APP_DEBUG=true` di `.env.example`: pastikan `false` di produksi. Seeder membuat akun `password123`: jangan dijalankan di produksi.
- Pengurus bisa mengeluarkan pengurus lain (hanya pendiri yang dilindungi).

## Putaran 2: perbaikan alur Barang Saya / Pinjam
- Halaman baru **Barang Saya** (`/komunitas/{id}/barang-saya`, menu "Barang Saya"/"Barangku"): daftar barang milik sendiri dengan filter status (Menunggu / Di Katalog / Dipinjam / Ditolak), alasan penolakan + tombol ajukan ulang, pengajuan pinjam yang masuk, info peminjam & keterlambatan, tombol Catat Peminjam / Edit / Hapus.
- **Katalog** kini hanya untuk menjelajah: barang sendiri diberi label "Milik Anda", tanpa tombol Pinjam/Edit/Hapus (diganti tombol "Kelola"). Daftar "Barang yang Anda Ajukan" dipindah ke Barang Saya; di katalog hanya muncul banner ringkas bila ada barang menunggu/ditolak.
- Dua alur terpisah di form peminjaman: **Pinjam** (barang milik sendiri tidak ditawarkan; ditolak juga di server) dan **Catat Peminjam** (pemilik mencatat peminjam rekan/pihak luar; data profil pemilik tidak lagi terisi otomatis sebagai data peminjam; langsung berstatus Disetujui).
- Setelah tambah/edit/hapus barang, pengguna diarahkan ke Barang Saya.
- Perbaikan logika: pengajuan kedua tidak bisa disetujui saat ada peminjaman lain yang sudah disetujui/berjalan untuk barang yang sama.
- Tes baru: `tests/Feature/AlurBarangSayaTest.php`; tes lama diperbarui (redirect setelah tambah barang).
