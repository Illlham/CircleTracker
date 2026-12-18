@php
    $tahap = $trx->tahapNomor();
    $isDitolak = $trx->status_transaksi === 'ditolak';
    $isPemilikBarang = (int) $trx->barang->pemilik_id === (int) Auth::id();
    $isPeminjam = $trx->peminjam_id ? ((int) $trx->peminjam_id === (int) Auth::id()) : $isPemilikBarang;
    $isPengurus = $isPengurus ?? Auth::user()->isAdminDi($komunitas);
    $bolehLihatPrivat = $isPemilikBarang || $isPeminjam || $isPengurus;
    $waUrl = $bolehLihatPrivat ? $trx->whatsappUrl() : null;

    // Sisa hari sampai estimasi kembali (negatif = terlambat), hanya relevan saat barang sedang dipinjam
    $sisaHari = null;
    if ($trx->status_transaksi === 'diterima' && $trx->estimasi_kembali) {
        $sisaHari = (int) round(now()->startOfDay()->diffInDays($trx->estimasi_kembali->copy()->startOfDay(), false));
    }

    // Petunjuk "apa langkah berikutnya" sesuai peran pengguna yang sedang melihat
    $perluTindakan = match (true) {
        $trx->status_transaksi === 'diajukan' && $isPemilikBarang  => true,
        $trx->status_transaksi === 'disetujui' && $isPeminjam      => true,
        $trx->status_transaksi === 'diterima' && $isPemilikBarang  => true,
        default => false,
    };
    $petunjuk = match (true) {
        $trx->status_transaksi === 'diajukan' && $isPemilikBarang  => 'Menunggu keputusan Anda: setujui atau tolak pengajuan ini.',
        $trx->status_transaksi === 'diajukan'                      => 'Menunggu persetujuan pemilik barang.',
        $trx->status_transaksi === 'disetujui' && $isPeminjam      => 'Disetujui. Ambil barangnya, lalu tekan "Konfirmasi Barang Diterima".',
        $trx->status_transaksi === 'disetujui'                     => 'Menunggu peminjam mengonfirmasi serah terima barang.',
        $trx->status_transaksi === 'diterima' && $isPemilikBarang  => 'Barang sedang dipinjam. Konfirmasi setelah barang dan jaminan sudah kembali.',
        $trx->status_transaksi === 'diterima' && $isPeminjam       => 'Kembalikan barang paling lambat ' . $trx->estimasi_kembali->format('d M Y') . '.',
        $trx->status_transaksi === 'diterima'                      => 'Barang sedang dipinjam.',
        $trx->status_transaksi === 'dikembalikan'                  => 'Selesai. Barang dan jaminan sudah dikembalikan.',
        default => null,
    };
    $badgeClass = match ($trx->status_transaksi) {
        'diajukan'     => 'bg-slate-100 text-slate-700',
        'disetujui'    => 'bg-indigo-100 text-indigo-800',
        'diterima'     => 'bg-amber-100 text-amber-800',
        'dikembalikan' => 'bg-emerald-100 text-emerald-800',
        'ditolak'      => 'bg-rose-100 text-rose-700',
        default        => 'bg-slate-100 text-slate-700',
    };
@endphp

<div class="bg-white rounded-2xl border shadow-sm p-4 sm:p-5 space-y-4 {{ $perluTindakan ? 'border-indigo-300 ring-1 ring-indigo-200' : 'border-slate-200' }}">
    <div class="flex flex-col sm:flex-row gap-4">
        <a href="{{ route('barang.show', [$komunitas, $trx->barang]) }}" class="shrink-0">
            <img src="{{ asset('storage/' . $trx->barang->foto_barang) }}"
                 alt="{{ $trx->barang->nama_barang }}"
                 class="w-full sm:w-24 h-36 sm:h-24 object-cover rounded-xl border border-slate-200">
        </a>

        <div class="flex-1 min-w-0 space-y-2">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <a href="{{ route('barang.show', [$komunitas, $trx->barang]) }}" class="font-bold text-base text-slate-800 hover:text-indigo-600">
                        {{ $trx->barang->nama_barang }}
                    </a>
                    <p class="text-xs text-slate-500">
                        Pemilik: <span class="font-medium text-slate-700">{{ $trx->barang->pemilik->nama_lengkap ?? '-' }}</span>
                    </p>
                </div>

                <div class="flex flex-wrap gap-1.5">
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full {{ $badgeClass }}">
                        {{ $trx->labelStatus() }}
                    </span>
                    @if($sisaHari !== null)
                        @if($sisaHari < 0)
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-rose-600 text-white">Terlambat {{ abs($sisaHari) }} hari</span>
                        @elseif($sisaHari === 0)
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-500 text-white">Jatuh tempo hari ini</span>
                        @elseif($sisaHari <= 2)
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">{{ $sisaHari }} hari lagi</span>
                        @endif
                    @endif
                    @if(in_array($trx->status_transaksi, ['diterima', 'dikembalikan'], true))
                        <span class="text-xs font-medium px-2.5 py-1 rounded-full {{ $trx->status_jaminan === 'ditahan' ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' }}">
                            Jaminan {{ ucfirst($trx->status_jaminan) }}
                        </span>
                    @endif
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-2 text-xs text-slate-600">
                <div class="space-y-0.5">
                    <p>
                        <span class="text-slate-400">Peminjam:</span>
                        <span class="font-semibold text-slate-800">{{ $trx->namaPeminjam() }}</span>
                        <span class="ml-1 px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">
                            {{ $trx->peminjam_id ? 'Rekan Komunitas' : 'Pihak Luar' }}
                        </span>
                    </p>
                    @if($bolehLihatPrivat)
                        <p><span class="text-slate-400">WA:</span> {{ $trx->noWaPeminjam() ?: '-' }}</p>
                        <p><span class="text-slate-400">Alamat:</span> {{ $trx->alamat_peminjam }}</p>
                    @else
                        <p class="text-slate-400 italic">Kontak &amp; alamat hanya terlihat oleh pemilik barang, peminjam, dan pengurus.</p>
                    @endif
                </div>

                <div class="space-y-0.5">
                    <p><span class="text-slate-400">Tanggal Pinjam:</span> {{ $trx->tanggal_pinjam->format('d M Y') }}</p>
                    <p><span class="text-slate-400">Estimasi Kembali:</span> {{ $trx->estimasi_kembali->format('d M Y') }}</p>
                    @if($trx->tanggal_kembali)
                        <p><span class="text-slate-400">Dikembalikan:</span> <span class="font-semibold text-emerald-700">{{ $trx->tanggal_kembali->format('d M Y') }}</span></p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Tracker Visual 4 Tahap -->
    @if(!$isDitolak)
        @php
            $steps = [
                1 => 'Diajukan',
                2 => 'Disetujui',
                3 => 'Diterima Peminjam',
                4 => 'Dikembalikan',
            ];
        @endphp
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 pt-2 border-t border-slate-100">
            @foreach($steps as $num => $label)
                @php
                    $done = $tahap >= $num;
                    $current = $tahap === $num;
                @endphp
                <div class="flex items-center gap-2 p-2 rounded-xl border text-xs {{ $done ? ($current ? 'bg-indigo-50 border-indigo-300 text-indigo-800 font-semibold' : 'bg-emerald-50 border-emerald-200 text-emerald-800') : 'bg-slate-50 border-slate-200 text-slate-400' }}">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold shrink-0 {{ $done ? ($current ? 'bg-indigo-600 text-white' : 'bg-emerald-600 text-white') : 'bg-slate-200 text-slate-500' }}">
                        {{ $num }}
                    </span>
                    <span class="truncate">{{ $label }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Jaminan & Foto -->
    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="text-xs">
            <p class="font-semibold text-slate-700">Jaminan: {{ $trx->jenis_jaminan }}</p>
            @if($bolehLihatPrivat)
                <p class="text-slate-500 mt-0.5">{{ $trx->keterangan_jaminan }}</p>
            @endif
        </div>
        @if($bolehLihatPrivat)
            <a href="{{ asset('storage/' . $trx->foto_jaminan) }}" target="_blank" rel="noopener"
               class="inline-flex items-center gap-2 text-xs font-semibold text-indigo-600 hover:underline shrink-0">
                <img src="{{ asset('storage/' . $trx->foto_jaminan) }}" alt="Bukti jaminan" loading="lazy"
                     class="w-10 h-10 object-cover rounded-lg border border-slate-300">
                Lihat Foto Jaminan
            </a>
        @endif
    </div>

    @if($petunjuk)
        <p class="text-xs sm:text-sm rounded-xl px-3.5 py-2.5 {{ $perluTindakan ? 'bg-indigo-50 border border-indigo-200 text-indigo-900 font-medium' : 'bg-slate-50 text-slate-600' }}">
            {{ $perluTindakan ? '👉 ' : '' }}{{ $petunjuk }}
        </p>
    @endif

    <!-- Aksi Transisi 4 Tahap & Pengingat WhatsApp -->
    @if(!empty($showActions) || !empty($showWaReminder))
        <div class="flex flex-wrap items-center gap-2 pt-1">
            @if(!empty($showActions))
                @if($trx->status_transaksi === 'diajukan' && $isPemilikBarang)
                    <form action="{{ route('transaksi.setujui', [$komunitas, $trx]) }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-3.5 py-2 rounded-xl text-xs transition">
                            Setujui Pengajuan
                        </button>
                    </form>
                    <form action="{{ route('transaksi.tolak', [$komunitas, $trx]) }}" method="POST"
                          data-confirm="{{ 'Tolak pengajuan peminjaman ' . $trx->barang->nama_barang . '?' }}" data-confirm-label="Ya, tolak">
                        @csrf
                        <button type="submit"
                                class="bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold px-3.5 py-2 rounded-xl text-xs transition">
                            Tolak Pengajuan
                        </button>
                    </form>
                @endif

                @if($trx->status_transaksi === 'disetujui' && $isPeminjam)
                    <form action="{{ route('transaksi.terima', [$komunitas, $trx]) }}" method="POST"
                          data-confirm="{{ 'Konfirmasi bahwa Anda sudah menerima ' . $trx->barang->nama_barang . '? Jaminan akan ditahan sampai barang kembali.' }}" data-confirm-label="Ya, sudah diterima">
                        @csrf
                        <button type="submit"
                                class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-3.5 py-2 rounded-xl text-xs transition">
                            Konfirmasi Barang Diterima
                        </button>
                    </form>
                @endif

                @if($trx->status_transaksi === 'diterima' && $isPemilikBarang)
                    <form action="{{ route('transaksi.kembalikan', [$komunitas, $trx]) }}" method="POST"
                          data-confirm="{{ 'Pastikan ' . $trx->barang->nama_barang . ' dan jaminannya sudah kembali. Lanjutkan?' }}" data-confirm-label="Ya, sudah kembali">
                        @csrf
                        <button type="submit"
                                class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-3.5 py-2 rounded-xl text-xs transition">
                            Konfirmasi Barang &amp; Jaminan Kembali
                        </button>
                    </form>
                @endif
            @endif

            @if($waUrl && ($isPemilikBarang || $isPengurus) && in_array($trx->status_transaksi, ['disetujui', 'diterima'], true))
                <a href="{{ $waUrl }}" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1.5 bg-green-50 hover:bg-green-100 border border-green-200 text-green-800 font-semibold px-3.5 py-2 rounded-xl text-xs transition">
                    Pengingat WhatsApp
                </a>
            @endif
        </div>
    @endif
</div>
