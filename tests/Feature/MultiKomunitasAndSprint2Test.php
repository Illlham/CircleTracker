<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Komunitas;
use App\Models\KomunitasUser;
use App\Models\LaporanKomunitas;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MultiKomunitasAndSprint2Test extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $nama, string $email, string $wa = '6281234567890'): User
    {
        return User::create([
            'nama_lengkap' => $nama,
            'email'        => $email,
            'no_wa'        => $wa,
            'password'     => 'password123',
            'status_akun'  => 'aktif',
        ]);
    }

    public function test_autentikasi_dan_halaman_profil_penjamin_default(): void
    {
        Storage::fake('public');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('togglePassword');
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('togglePassword')
            ->assertDontSee('Daftar Anggota');

        $user = $this->buatUser('Ayu Lestari', 'ayu@example.com');

        $this->actingAs($user)->get(route('profil.edit'))
            ->assertOk()
            ->assertSee('Alat Penjamin Default');

        $this->actingAs($user)->put(route('profil.update'), [
            'nama_lengkap'               => 'Ayu Lestari Updated',
            'no_wa'                      => '628111222333',
            'alamat'                     => 'Jl. Mawar No. 5',
            'foto_profil'                => UploadedFile::fake()->image('avatar.jpg'),
            'jenis_jaminan_default'      => 'KTP',
            'keterangan_jaminan_default' => 'KTP Ayu Asli',
            'foto_jaminan_default'       => UploadedFile::fake()->image('ktp-ayu.jpg'),
        ])->assertRedirect();

        $user->refresh();
        $this->assertEquals('Ayu Lestari Updated', $user->nama_lengkap);
        $this->assertEquals('Jl. Mawar No. 5', $user->alamat);
        $this->assertTrue($user->hasProfilPenjaminLengkap());
        Storage::disk('public')->assertExists($user->foto_profil);
        Storage::disk('public')->assertExists($user->foto_jaminan_default);
    }

    public function test_komunitas_publik_privat_pencarian_persetujuan_masuk_dan_tawaran_pengurus(): void
    {
        $pendiri = $this->buatUser('Raka Pendiri', 'raka@example.com');
        $pencari = $this->buatUser('Sinta Pencari', 'sinta@example.com', '628222222222');
        $calonPrivat = $this->buatUser('Doni Privat', 'doni@example.com', '628333333333');

        // Buat komunitas publik & privat
        $this->actingAs($pendiri)->post(route('komunitas.store'), [
            'nama_komunitas' => 'Komunitas Kamera Publik',
            'deskripsi'      => 'Berbagi lensa dan kamera',
            'visibilitas'    => 'publik',
        ])->assertRedirect();

        $this->actingAs($pendiri)->post(route('komunitas.store'), [
            'nama_komunitas' => 'Komunitas Alat Privat',
            'deskripsi'      => 'Khusus anggota undangan',
            'visibilitas'    => 'privat',
        ])->assertRedirect();

        $komPublik = Komunitas::where('nama_komunitas', 'Komunitas Kamera Publik')->firstOrFail();
        $komPrivat = Komunitas::where('nama_komunitas', 'Komunitas Alat Privat')->firstOrFail();

        // Pencarian komunitas publik di /beranda hanya menampilkan publik
        $resBeranda = $this->actingAs($pencari)->get(route('beranda', ['q' => 'Komunitas']));
        $resBeranda->assertOk()
            ->assertSee('Komunitas Kamera Publik')
            ->assertDontSee('Komunitas Alat Privat')
            ->assertDontSee('Jadi Admin')
            ->assertDontSee('Admin Tetap');

        // Ajukan bergabung ke komunitas publik -> status_anggota = pending (belum bisa buka ruang komunitas)
        $this->actingAs($pencari)->post(route('komunitas.ajukan', $komPublik))
            ->assertRedirect(route('beranda'));
        $this->assertDatabaseHas('komunitas_user', [
            'komunitas_id'   => $komPublik->komunitas_id,
            'user_id'        => $pencari->user_id,
            'status_anggota' => 'pending',
        ]);
        $this->actingAs($pencari)->get(route('komunitas.show', $komPublik))->assertForbidden();

        // Gabung via kode undangan ke komunitas privat -> status_anggota = pending juga
        $this->actingAs($calonPrivat)->post(route('komunitas.join'), [
            'kode_undangan' => $komPrivat->kode_undangan,
        ])->assertRedirect(route('beranda'));
        $this->assertDatabaseHas('komunitas_user', [
            'komunitas_id'   => $komPrivat->komunitas_id,
            'user_id'        => $calonPrivat->user_id,
            'status_anggota' => 'pending',
        ]);

        // Pengurus ubah visibilitas komunitas publik ke privat dan setujui pencari
        $this->actingAs($pendiri)->patch(route('komunitas.visibilitas.update', $komPublik), [
            'visibilitas' => 'privat',
        ])->assertRedirect();
        $this->assertEquals('privat', $komPublik->fresh()->visibilitas);

        $this->actingAs($pendiri)->post(route('komunitas.permintaan.terima', [$komPublik, $pencari]))
            ->assertRedirect();
        $this->assertTrue($pencari->fresh()->isAktifDi($komPublik));

        // Pengurus tolak permintaan di komunitas privat
        $this->actingAs($pendiri)->post(route('komunitas.permintaan.tolak', [$komPrivat, $calonPrivat]))
            ->assertRedirect();
        $this->assertDatabaseHas('komunitas_user', [
            'komunitas_id'   => $komPrivat->komunitas_id,
            'user_id'        => $calonPrivat->user_id,
            'status_anggota' => 'ditolak',
        ]);

        // Tawaran pengurus ke pencari -> terima -> akses /kelola terbuka
        $this->actingAs($pendiri)->post(route('komunitas.tawaran.kirim', [$komPublik, $pencari]))
            ->assertRedirect();
        $this->actingAs($pencari)->get(route('komunitas.show', $komPublik))
            ->assertOk()
            ->assertSee('Undangan Menjadi Pengurus Komunitas');
        $this->actingAs($pencari)->post(route('komunitas.tawaran.terima', $komPublik))
            ->assertRedirect(route('komunitas.show', $komPublik));
        $this->assertTrue($pencari->fresh()->isAdminDi($komPublik));
        $this->actingAs($pencari)->get(route('komunitas.kelola', $komPublik))->assertOk();
    }

    public function test_persetujuan_barang_baru_dan_filter_katalog(): void
    {
        Storage::fake('public');

        $pengurus = $this->buatUser('Pengurus', 'pengurus@example.com');
        $anggota = $this->buatUser('Anggota', 'anggota@example.com');

        $this->actingAs($pengurus)->post(route('komunitas.store'), [
            'nama_komunitas' => 'Komunitas Inventaris',
            'visibilitas'    => 'publik',
        ]);
        $komunitas = Komunitas::firstOrFail();

        KomunitasUser::create([
            'komunitas_id'   => $komunitas->komunitas_id,
            'user_id'        => $anggota->user_id,
            'role'           => 'anggota',
            'status_anggota' => 'aktif',
        ]);

        // Barang dari pengurus langsung disetujui
        $this->actingAs($pengurus)->post(route('barang.store', $komunitas), [
            'nama_barang' => 'Proyektor Kantor',
            'foto_barang' => UploadedFile::fake()->image('proyektor.jpg'),
        ])->assertRedirect(route('komunitas.show', $komunitas));

        // Barang dari anggota biasa berstatus pending, belum tampil di katalog umum
        $this->actingAs($anggota)->post(route('barang.store', $komunitas), [
            'nama_barang' => 'Tripod Anggota',
            'foto_barang' => UploadedFile::fake()->image('tripod.jpg'),
        ])->assertRedirect(route('komunitas.show', $komunitas));

        $tripod = Barang::where('nama_barang', 'Tripod Anggota')->firstOrFail();
        $this->assertEquals('pending', $tripod->status_persetujuan);

        // Pengurus belum melihat Tripod di katalog publik, tapi melihatnya di halaman kelola
        $this->actingAs($pengurus)->get(route('komunitas.show', $komunitas))
            ->assertSee('Proyektor Kantor')
            ->assertDontSee('Tripod Anggota');

        $this->actingAs($pengurus)->get(route('komunitas.kelola', $komunitas))
            ->assertOk()
            ->assertSee('Tripod Anggota');

        // Pengurus menyetujui Tripod
        $this->actingAs($pengurus)->post(route('komunitas.barang.setujui', [$komunitas, $tripod]))
            ->assertRedirect();
        $this->assertEquals('disetujui', $tripod->fresh()->status_persetujuan);

        // Kini Tripod tampil di katalog umum & filter tersedia
        $this->actingAs($anggota)->get(route('komunitas.show', [$komunitas, 'status' => 'tersedia']))
            ->assertOk()
            ->assertSee('Tripod Anggota');
    }

    public function test_siklus_4_tahap_peminjaman_profil_otomatis_pengingat_wa_dan_laporan(): void
    {
        Storage::fake('public');

        $pemilik = $this->buatUser('Pemilik Barang', 'pemilik@example.com', '08111111111');
        $peminjam = $this->buatUser('Peminjam Barang', 'peminjam@example.com', '08222222222');

        $this->actingAs($pemilik)->post(route('komunitas.store'), [
            'nama_komunitas' => 'Komunitas Siklus 4 Tahap',
            'visibilitas'    => 'publik',
        ]);
        $komunitas = Komunitas::firstOrFail();

        KomunitasUser::create([
            'komunitas_id'   => $komunitas->komunitas_id,
            'user_id'        => $peminjam->user_id,
            'role'           => 'anggota',
            'status_anggota' => 'aktif',
        ]);

        // Pemilik tambah barang (langsung disetujui karena pengurus)
        $this->actingAs($pemilik)->post(route('barang.store', $komunitas), [
            'nama_barang' => 'Kamera Mirrorless',
            'foto_barang' => UploadedFile::fake()->image('kamera.jpg'),
        ]);
        $barang = Barang::firstOrFail();

        // Tahap 1: Peminjam belum melengkapi profil, mengisi langsung saat pengajuan -> otomatis tersimpan ke profilnya
        $this->actingAs($peminjam)->post(route('transaksi.store', $komunitas), [
            'barang_id'          => $barang->barang_id,
            'tipe_peminjam'      => 'anggota',
            'peminjam_id'        => $peminjam->user_id,
            'alamat_peminjam'    => 'Jl. Anggrek No. 8',
            'tanggal_pinjam'     => '2026-12-13',
            'estimasi_kembali'   => '2026-12-16',
            'jenis_jaminan'      => 'KTP',
            'keterangan_jaminan' => 'KTP Peminjam Asli',
            'foto_jaminan'       => UploadedFile::fake()->image('ktp-peminjam.jpg'),
        ])->assertRedirect(route('transaksi.index', $komunitas));

        $peminjam->refresh();
        $this->assertTrue($peminjam->hasProfilPenjaminLengkap());
        $this->assertEquals('Jl. Anggrek No. 8', $peminjam->alamat);

        $trx = Transaksi::firstOrFail();
        $this->assertEquals('diajukan', $trx->status_transaksi);
        $this->assertEquals('tersedia', $barang->fresh()->status_barang);

        // Tahap 2: Pemilik menyetujui pengajuan (peminjam biasa tidak boleh menyetujui)
        $this->actingAs($peminjam)->post(route('transaksi.setujui', [$komunitas, $trx]))->assertForbidden();
        $this->actingAs($pemilik)->post(route('transaksi.setujui', [$komunitas, $trx]))->assertRedirect();
        $this->assertEquals('disetujui', $trx->fresh()->status_transaksi);

        // Tahap 3: Peminjam konfirmasi barang diterima -> status_barang = dipinjam, status_jaminan = ditahan
        $this->actingAs($pemilik)->post(route('transaksi.terima', [$komunitas, $trx]))->assertForbidden();
        $this->actingAs($peminjam)->post(route('transaksi.terima', [$komunitas, $trx]))->assertRedirect();
        $this->assertEquals('diterima', $trx->fresh()->status_transaksi);
        $this->assertEquals('ditahan', $trx->fresh()->status_jaminan);
        $this->assertEquals('dipinjam', $barang->fresh()->status_barang);

        // Pemantauan di kelola menampilkan tombol Pengingat WhatsApp wa.me/628222222222
        $this->actingAs($pemilik)->get(route('komunitas.kelola', $komunitas))
            ->assertOk()
            ->assertSee('https://wa.me/628222222222')
            ->assertSee('Pengingat WhatsApp');

        // Tahap 4: Pemilik konfirmasi barang & jaminan kembali -> tanggal_kembali terisi, barang tersedia, jaminan dikembalikan
        $this->actingAs($pemilik)->post(route('transaksi.kembalikan', [$komunitas, $trx]))->assertRedirect();
        $trx->refresh();
        $this->assertEquals('dikembalikan', $trx->status_transaksi);
        $this->assertEquals('dikembalikan', $trx->status_jaminan);
        $this->assertNotNull($trx->tanggal_kembali);
        $this->assertEquals('tersedia', $barang->fresh()->status_barang);

        // Pengajuan ulang memanfaatkan foto jaminan default dari profil tanpa upload baru
        $this->actingAs($peminjam)->post(route('transaksi.store', $komunitas), [
            'barang_id'          => $barang->barang_id,
            'tipe_peminjam'      => 'anggota',
            'peminjam_id'        => $peminjam->user_id,
            'alamat_peminjam'    => $peminjam->alamat,
            'tanggal_pinjam'     => '2026-12-17',
            'estimasi_kembali'   => '2026-12-19',
            'jenis_jaminan'      => $peminjam->jenis_jaminan_default,
            'keterangan_jaminan' => $peminjam->keterangan_jaminan_default,
        ])->assertRedirect(route('transaksi.index', $komunitas));

        // Peminjam mengirim laporan masalah komunitas dan pengurus menindaklanjutinya
        $this->actingAs($peminjam)->post(route('laporan.store', $komunitas), [
            'judul_laporan'     => 'Lensa sedikit berdebu',
            'deskripsi_masalah' => 'Mohon dicek kembali sebelum peminjaman berikutnya.',
            'barang_id'         => $barang->barang_id,
            'bukti_foto'        => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect();

        $laporan = LaporanKomunitas::firstOrFail();
        $this->assertEquals('baru', $laporan->status_laporan);
        Storage::disk('public')->assertExists($laporan->bukti_foto);

        $this->actingAs($pemilik)->patch(route('laporan.update', [$komunitas, $laporan]), [
            'status_laporan'  => 'selesai',
            'tanggapan_admin' => 'Sudah dibersihkan dan siap digunakan kembali.',
        ])->assertRedirect();

        $laporan->refresh();
        $this->assertEquals('selesai', $laporan->status_laporan);
        $this->assertEquals('Sudah dibersihkan dan siap digunakan kembali.', $laporan->tanggapan_admin);
    }
}
