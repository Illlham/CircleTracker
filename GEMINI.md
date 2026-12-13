# CircleTracker — Project Context & Engineering Rules

## 1. Gambaran Sistem & Tech Stack
- **Deskripsi:** Aplikasi web responsif (*mobile-first*) untuk mencatat dan melacak perputaran peminjaman barang (buku, elektronik, perlengkapan) di dalam lingkup komunitas secara tertib dan non-komersial.
- **Model Komunitas (Seperti Grup):**
  - Setiap user mendaftar dan login sebagai pengguna biasa, dapat melengkapi profil (foto, alamat, dan alat penjamin default), serta membuat maupun bergabung ke banyak komunitas.
  - Pengurus (`admin` di komunitas terkait) dapat mengatur visibilitas komunitas (`publik` atau `privat`), menyetujui/menolak permintaan masuk anggota, melihat daftar lengkap anggota, mengangkat pengurus baru (dengan persetujuan terima/tolak dari anggota), menyetujui/menolak barang baru, memantau 4 tahap pergerakan barang, serta menindaklanjuti laporan masalah.
- **Tech Stack:** Laravel (PHP 8.2+, MVC/OOP), Laravel Blade + Tailwind CSS (*mobile-first*), MySQL, penyimpanan file disk `public` (`php artisan storage:link`), dan WhatsApp URL API (`https://wa.me/<no_wa>?text=...`).

## 2. Aturan Tampilan & Copywriting UI (Wajib Dipatuhi)
- **Jangan tulis istilah role secara gamblang di UI:** Hindari label seperti *"Jadi Admin"*, *"Admin Tetap"*, atau *"Daftar sebagai Anggota"* pada tombol, badge, judul, maupun pesan notifikasi. Gunakan bahasa natural yang fokus pada aktivitas (contoh: *"Buat Komunitas"*, *"Kelola Komunitas"*, *"Ajukan Bergabung"*, *"Undang Jadi Pengurus"*).
- **Show/Hide Password:** Semua kolom kata sandi wajib memiliki tombol ikon mata untuk menampilkan/menyembunyikan password.
- **Mobile-First:** Seluruh kartu katalog, pelacak tahapan transaksi, pencarian komunitas, dan form wajib responsif di layar ponsel.

## 3. Skema Database (6 Tabel Utama)
1. **`users`**:
   - `user_id` (PK), `nama_lengkap`, `email` (UNIQUE), `no_wa`, `password` (auto-hashed via model cast)
   - `foto_profil` (VARCHAR, nullable), `alamat` (TEXT, nullable)
   - `jenis_jaminan_default` (VARCHAR, nullable), `keterangan_jaminan_default` (VARCHAR, nullable), `foto_jaminan_default` (VARCHAR, nullable)
   - `status_akun` (`aktif`, `nonaktif`), `timestamps`
2. **`komunitas`**:
   - `komunitas_id` (PK), `pembuat_id` (FK -> `users.user_id`), `nama_komunitas`, `kode_undangan` (UNIQUE), `deskripsi` (TEXT, nullable), `visibilitas` (`publik`, `privat`, default `'publik'`), `timestamps`
3. **`komunitas_user`** (Pivot Keanggotaan):
   - `id` (PK), `komunitas_id` (FK), `user_id` (FK), `role` (`admin`, `anggota`, default `'anggota'`), `status_anggota` (`pending`, `aktif`, `ditolak`, `dikeluarkan`, default `'pending'`), `status_tawaran_admin` (`none`, `pending`, default `'none'`), `timestamps`
4. **`barang`**:
   - `barang_id` (PK), `pemilik_id` (FK -> `users.user_id`), `komunitas_id` (FK -> `komunitas.komunitas_id`), `nama_barang`, `deskripsi` (TEXT, nullable), `foto_barang` (VARCHAR, wajib upload), `status_barang` (`tersedia`, `dipinjam`, default `'tersedia'`), `status_persetujuan` (`pending`, `disetujui`, `ditolak`, default `'pending'`), `catatan_admin` (VARCHAR, nullable), `timestamps`
5. **`transaksi`**:
   - `transaksi_id` (PK), `barang_id` (FK -> `barang.barang_id`), `peminjam_id` (FK -> `users.user_id`, nullable jika pihak luar)
   - `nama_peminjam_luar` (VARCHAR, nullable), `no_wa_luar` (VARCHAR, nullable), `alamat_peminjam` (TEXT, wajib diisi dari profil peminjam atau input manual)
   - `jenis_jaminan` (VARCHAR, wajib), `keterangan_jaminan` (VARCHAR, wajib), `foto_jaminan` (VARCHAR, wajib), `status_jaminan` (`ditahan`, `dikembalikan`, default `'ditahan'`)
   - `tanggal_pinjam` (DATE), `estimasi_kembali` (DATE), `tanggal_kembali` (DATE, nullable)
   - `status_transaksi` (`diajukan`, `disetujui`, `diterima`, `dikembalikan`, `ditolak`, default `'diajukan'`), `timestamps`
6. **`laporan_komunitas`**:
   - `laporan_id` (PK), `komunitas_id` (FK -> `komunitas.komunitas_id`), `pelapor_id` (FK -> `users.user_id`), `barang_id` (FK nullable -> `barang.barang_id`), `terlapor_id` (FK nullable -> `users.user_id`), `judul_laporan` (VARCHAR), `deskripsi_masalah` (TEXT), `bukti_foto` (VARCHAR, nullable), `status_laporan` (`baru`, `ditinjau`, `selesai`, default `'baru'`), `tanggapan_admin` (TEXT, nullable), `timestamps`

## 4. Aturan Bisnis Inti
- **Profil Penjamin Wajib untuk Pinjam:** Sebelum mengajukan peminjaman, jika profil peminjam belum memiliki `alamat` dan `jenis_jaminan_default` + `foto_jaminan_default`, arahkan user melengkapi profil terlebih dahulu (atau izinkan isi langsung saat pengajuan yang sekaligus tersimpan ke profil).
- **Persetujuan Barang Baru:** Barang yang ditambahkan oleh anggota biasa berstatus `pending` dan tidak tampil di katalog umum sampai pengurus menyetujuinya (`disetujui`). Barang yang ditambahkan pengurus langsung berstatus `disetujui`.
- **Siklus 4 Tahap Pergerakan Barang:**
  1. `diajukan`: Peminjam mengajukan pinjaman -> menunggu konfirmasi pemilik barang.
  2. `disetujui`: Pemilik barang menyetujui pengajuan -> menunggu serah terima barang ke peminjam.
  3. `diterima`: Peminjam mengonfirmasi barang sudah diterima -> `status_barang` berubah menjadi `'dipinjam'` (Habis) dan `status_jaminan = 'ditahan'`.
  4. `dikembalikan`: Peminjam mengembalikan barang & pemilik mengonfirmasi penerimaan kembali -> `tanggal_kembali` terisi, `status_barang` kembali `'tersedia'`, dan `status_jaminan = 'dikembalikan'`.