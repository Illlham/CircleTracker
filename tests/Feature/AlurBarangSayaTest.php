<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\Komunitas;
use App\Models\KomunitasUser;
use App\Models\Transaksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AlurBarangSayaTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $nama, string $email): User
    {
        return User::create([
            'nama_lengkap' => $nama,
            'email'        => $email,
            'no_wa'        => '081200000000',
            'password'     => 'password123',
            'status_akun'  => 'aktif',
        ]);
    }

    private function gabungkan(Komunitas $komunitas, User $user): void
    {
        KomunitasUser::create([
            'komunitas_id'   => $komunitas->komunitas_id,
            'user_id'        => $user->user_id,
            'role'           => 'anggota',
            'status_anggota' => 'aktif',
        ]);
    }

    /** Pemilik (pengurus) membuat komunitas dan satu barang yang langsung disetujui. */
    private function siapkan(): array
    {
        Storage::fake('public');
        $pemilik = $this->buatUser('Pemilik', 'pemilik@example.com');

        $this->actingAs($pemilik)->post(route('komunitas.store'), [
            'nama_komunitas' => 'Komunitas Uji',
            'visibilitas'    => 'publik',
        ]);
        $komunitas = Komunitas::firstOrFail();

        $this->actingAs($pemilik)->post(route('barang.store', $komunitas), [
            'nama_barang' => 'Kamera Uji',
            'foto_barang' => UploadedFile::fake()->image('kamera.jpg'),
        ]);

        return [$pemilik, $komunitas, Barang::firstOrFail()];
    }

    private function dataPinjam(Barang $barang, array $extra = []): array
    {
        return array_merge([
            'barang_id'          => $barang->barang_id,
            'tipe_peminjam'      => 'anggota',
            'alamat_peminjam'    => 'Jl. Uji No. 1',
            'tanggal_pinjam'     => '2026-12-14',
            'estimasi_kembali'   => '2026-12-16',
            'jenis_jaminan'      => 'KTP',
            'keterangan_jaminan' => 'KTP asli',
            'foto_jaminan'       => UploadedFile::fake()->image('ktp.jpg'),
        ], $extra);
    }

    public function test_barang_sendiri_tidak_bisa_dipinjam_sendiri(): void
    {
        [$pemilik, $komunitas, $barang] = $this->siapkan();

        // Katalog tidak menawarkan tombol pinjam untuk barang milik sendiri
        $this->actingAs($pemilik)->get(route('komunitas.show', $komunitas))
            ->assertOk()
            ->assertSee('Milik Anda')
            ->assertDontSee(route('transaksi.create', [$komunitas, $barang]));

        // Server juga menolak jika dipaksa
        $this->actingAs($pemilik)->post(route('transaksi.store', $komunitas), $this->dataPinjam($barang, [
            'peminjam_id' => $pemilik->user_id,
        ]))->assertSessionHasErrors('barang_id');

        $this->assertSame(0, Transaksi::count());
    }

    public function test_barang_saya_terpisah_dari_katalog(): void
    {
        [$pemilik, $komunitas] = $this->siapkan();
        $anggota = $this->buatUser('Anggota', 'anggota@example.com');
        $this->gabungkan($komunitas, $anggota);

        $this->actingAs($anggota)->post(route('barang.store', $komunitas), [
            'nama_barang' => 'Tripod Pending',
            'foto_barang' => UploadedFile::fake()->image('tripod.jpg'),
        ])->assertRedirect(route('barang.saya', $komunitas));

        // Pemilik barang melihat statusnya di "Barang Saya", tidak di katalog umum
        $this->actingAs($anggota)->get(route('barang.saya', $komunitas))
            ->assertOk()
            ->assertSee('Tripod Pending')
            ->assertSee('Menunggu Persetujuan');

        $this->actingAs($anggota)->get(route('komunitas.show', $komunitas))
            ->assertOk()
            ->assertDontSee('Tripod Pending');

        // Barang milik orang lain tidak muncul di "Barang Saya"
        $this->actingAs($anggota)->get(route('barang.saya', $komunitas))
            ->assertDontSee('Kamera Uji');
    }

    public function test_pemilik_mencatat_peminjam_luar_langsung_disetujui(): void
    {
        [$pemilik, $komunitas, $barang] = $this->siapkan();

        $this->actingAs($pemilik)->get(route('transaksi.create', [$komunitas, $barang]))
            ->assertOk()
            ->assertSee('Catat Peminjam Barang Saya');

        $this->actingAs($pemilik)->post(route('transaksi.store', $komunitas), $this->dataPinjam($barang, [
            'tipe_peminjam'      => 'luar',
            'nama_peminjam_luar' => 'Tetangga',
            'no_wa_luar'         => '081300000000',
        ]))->assertRedirect(route('transaksi.index', $komunitas));

        $this->assertSame('disetujui', Transaksi::firstOrFail()->status_transaksi);
    }

    public function test_pengajuan_kedua_tidak_bisa_disetujui_saat_ada_yang_disetujui(): void
    {
        [$pemilik, $komunitas, $barang] = $this->siapkan();
        $a = $this->buatUser('Peminjam A', 'a@example.com');
        $b = $this->buatUser('Peminjam B', 'b@example.com');
        $this->gabungkan($komunitas, $a);
        $this->gabungkan($komunitas, $b);

        foreach ([$a, $b] as $peminjam) {
            $this->actingAs($peminjam)->post(route('transaksi.store', $komunitas), $this->dataPinjam($barang, [
                'peminjam_id' => $peminjam->user_id,
            ]))->assertRedirect(route('transaksi.index', $komunitas));
        }

        [$trxA, $trxB] = Transaksi::orderBy('transaksi_id')->get()->all();

        $this->actingAs($pemilik)->post(route('transaksi.setujui', [$komunitas, $trxA]))->assertRedirect();
        $this->assertSame('disetujui', $trxA->fresh()->status_transaksi);

        $this->actingAs($pemilik)->post(route('transaksi.setujui', [$komunitas, $trxB]))
            ->assertSessionHasErrors('msg');
        $this->assertSame('diajukan', $trxB->fresh()->status_transaksi);
    }
}
