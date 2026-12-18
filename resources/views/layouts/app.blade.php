<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#4338ca">
    <title>@yield('title', 'CircleTracker') — Inventaris Komunitas</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        html { scroll-behavior: smooth; }
        :focus-visible { outline: 2px solid #4f46e5; outline-offset: 2px; }
        dialog#confirm-dialog::backdrop { background: rgb(15 23 42 / .5); }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } * { transition: none !important; } }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col antialiased">
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:z-[100] focus:m-2 focus:bg-white focus:text-indigo-700 focus:px-3 focus:py-2 focus:rounded-lg">
        Lewati ke konten
    </a>

    @auth
    @php
        $navKomunitas = $komunitas ?? (request()->route('komunitas') instanceof \App\Models\Komunitas ? request()->route('komunitas') : null);
        $isPengurusNav = $navKomunitas ? Auth::user()->isAdminDi($navKomunitas) : false;

        $icons = [
            'beranda'    => 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10',
            'katalog'    => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
            'barangku'   => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
            'peminjaman' => 'M7 7h12m0 0l-4-4m4 4l-4 4M17 17H5m0 0l4-4m-4 4l4 4',
            'kelola'     => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6l8-3zM9 12l2 2 4-4',
            'profil'     => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
        ];

        $navItems = [
            ['label' => 'Beranda', 'href' => route('beranda'), 'icon' => 'beranda', 'active' => request()->routeIs('beranda')],
        ];
        if ($navKomunitas) {
            $navItems[] = ['label' => 'Katalog', 'href' => route('komunitas.show', $navKomunitas), 'icon' => 'katalog', 'active' => request()->routeIs('komunitas.show', 'barang.show')];
            $navItems[] = ['label' => 'Barang Saya', 'mobile' => 'Barangku', 'href' => route('barang.saya', $navKomunitas), 'icon' => 'barangku', 'active' => request()->routeIs('barang.saya', 'barang.create', 'barang.edit')];
            $navItems[] = ['label' => 'Pinjaman', 'href' => route('transaksi.index', $navKomunitas), 'icon' => 'peminjaman', 'active' => request()->routeIs('transaksi.*')];
            if ($isPengurusNav) {
                $navItems[] = ['label' => 'Kelola', 'href' => route('komunitas.kelola', $navKomunitas), 'icon' => 'kelola', 'active' => request()->routeIs('komunitas.kelola')];
            }
        }
        $navItems[] = ['label' => 'Profil', 'href' => route('profil.edit'), 'icon' => 'profil', 'active' => request()->routeIs('profil.*')];

        $inisial = mb_strtoupper(mb_substr(Auth::user()->nama_lengkap, 0, 1));
    @endphp

    {{-- Bilah atas --}}
    <header class="bg-indigo-700 text-white shadow-sm sticky top-0 z-40">
        <div class="max-w-5xl mx-auto px-4 h-14 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ route('beranda') }}" class="font-bold text-lg tracking-tight shrink-0">CircleTracker</a>
                @if($navKomunitas)
                    <span class="text-xs bg-indigo-900/70 text-indigo-100 px-2.5 py-1 rounded-full truncate max-w-[140px] sm:max-w-[220px]"
                          title="{{ $navKomunitas->nama_komunitas }}">
                        {{ $navKomunitas->nama_komunitas }}
                    </span>
                @endif
            </div>

            <nav class="hidden sm:flex items-center gap-1 text-sm" aria-label="Menu utama">
                @foreach($navItems as $item)
                    <a href="{{ $item['href'] }}" @if($item['active']) aria-current="page" @endif
                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition {{ $item['active'] ? 'bg-indigo-900/70 font-semibold' : 'hover:bg-indigo-600' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icons[$item['icon']] }}"/></svg>
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                <a href="{{ route('profil.edit') }}" class="hidden sm:flex items-center gap-2 text-xs text-indigo-100 hover:text-white" title="Profil Anda">
                    <span class="w-7 h-7 rounded-full bg-white/20 flex items-center justify-center font-semibold">{{ $inisial }}</span>
                </a>
                <form action="{{ route('logout') }}" method="POST" data-confirm="Keluar dari akun Anda?" data-confirm-label="Ya, keluar">
                    @csrf
                    <button type="submit" class="bg-white/10 hover:bg-white/20 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </header>
    @endauth

    <main id="konten" class="flex-1 max-w-5xl w-full mx-auto px-4 py-5 sm:py-6 {{ auth()->check() ? 'pb-28 sm:pb-8' : '' }}">
        @if(session('success'))
            <div data-flash data-autohide="7000" role="status"
                 class="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-start gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-emerald-600 mt-px" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                <p class="flex-1">{{ session('success') }}</p>
                <button type="button" data-dismiss class="text-emerald-700 hover:text-emerald-900 text-lg leading-none" aria-label="Tutup pesan">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div data-flash role="alert"
                 class="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-900 text-sm flex items-start gap-2.5">
                <svg class="w-5 h-5 shrink-0 text-rose-600 mt-px" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
                <div class="flex-1">
                    @if($errors->count() > 1)
                        <p class="font-semibold mb-1">Mohon periksa {{ $errors->count() }} isian berikut:</p>
                        <ul class="list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p>{{ $errors->first() }}</p>
                    @endif
                </div>
                <button type="button" data-dismiss class="text-rose-700 hover:text-rose-900 text-lg leading-none" aria-label="Tutup pesan">&times;</button>
            </div>
        @endif

        @yield('content')
    </main>

    @auth
    {{-- Menu bawah untuk ponsel (mudah dijangkau ibu jari) --}}
    <nav class="sm:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-slate-200 shadow-[0_-2px_8px_rgba(15,23,42,.06)]"
         style="padding-bottom: env(safe-area-inset-bottom, 0px)" aria-label="Menu utama">
        <ul class="grid" style="grid-template-columns: repeat({{ count($navItems) }}, minmax(0, 1fr))">
            @foreach($navItems as $item)
                <li>
                    <a href="{{ $item['href'] }}" @if($item['active']) aria-current="page" @endif
                       class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-medium transition {{ $item['active'] ? 'text-indigo-700' : 'text-slate-500' }}">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="{{ $item['active'] ? 2.2 : 1.8 }}" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icons[$item['icon']] }}"/></svg>
                        {{ $item['mobile'] ?? $item['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
    @endauth

    {{-- Dialog konfirmasi (pengganti confirm() bawaan browser) --}}
    <dialog id="confirm-dialog" class="rounded-2xl p-0 w-[min(92vw,24rem)] shadow-xl backdrop:bg-slate-900/50" aria-labelledby="confirm-text">
        <div class="p-5">
            <p id="confirm-text" class="text-sm text-slate-800 font-medium"></p>
        </div>
        <div class="px-5 pb-5 flex justify-end gap-2">
            <button type="button" id="confirm-cancel" class="px-4 py-2 rounded-xl text-sm font-medium bg-slate-100 hover:bg-slate-200 text-slate-700">Batal</button>
            <button type="button" id="confirm-ok" class="px-4 py-2 rounded-xl text-sm font-semibold bg-indigo-600 hover:bg-indigo-700 text-white"></button>
        </div>
    </dialog>

    <script>
    (function () {
        // Tutup pesan + hilang otomatis untuk pesan sukses
        document.querySelectorAll('[data-flash]').forEach(function (el) {
            var btn = el.querySelector('[data-dismiss]');
            if (btn) btn.addEventListener('click', function () { el.remove(); });
            var ms = parseInt(el.dataset.autohide || '0', 10);
            if (ms > 0) setTimeout(function () { el.remove(); }, ms);
        });

        var dialog = document.getElementById('confirm-dialog');
        var okBtn = document.getElementById('confirm-ok');
        var cancelBtn = document.getElementById('confirm-cancel');
        var pending = null;

        function tanya(pesan, label, onYes) {
            if (!dialog || typeof dialog.showModal !== 'function') {
                if (window.confirm(pesan)) onYes();
                return;
            }
            document.getElementById('confirm-text').textContent = pesan; // textContent: aman dari XSS
            okBtn.textContent = label || 'Ya, lanjutkan';
            pending = onYes;
            dialog.showModal();
            cancelBtn.focus();
        }
        if (dialog) {
            cancelBtn.addEventListener('click', function () { pending = null; dialog.close(); });
            okBtn.addEventListener('click', function () { var f = pending; pending = null; dialog.close(); if (f) f(); });
            dialog.addEventListener('click', function (e) { if (e.target === dialog) { pending = null; dialog.close(); } });
        }

        document.addEventListener('submit', function (e) {
            var form = e.target;
            if (!(form instanceof HTMLFormElement)) return;

            // 1) Konfirmasi untuk aksi penting: <form data-confirm="..." data-confirm-label="...">
            var pesan = form.dataset.confirm;
            if (pesan && form.dataset.confirmed !== '1') {
                e.preventDefault();
                tanya(pesan, form.dataset.confirmLabel, function () {
                    form.dataset.confirmed = '1';
                    form.requestSubmit();
                });
                return;
            }

            // 2) Cegah klik ganda: nonaktifkan tombol kirim pada form POST
            if (form.method && form.method.toLowerCase() === 'post') {
                form.querySelectorAll('button[type="submit"]').forEach(function (b) {
                    b.dataset.semula = b.innerHTML;
                    b.disabled = true;
                    b.classList.add('opacity-60', 'cursor-wait');
                    b.textContent = 'Memproses…';
                });
            }
        });

        // Tombol dipulihkan jika halaman dibuka lagi lewat tombol "kembali"
        window.addEventListener('pageshow', function (e) {
            if (!e.persisted) return;
            document.querySelectorAll('button[data-semula]').forEach(function (b) {
                b.innerHTML = b.dataset.semula;
                b.disabled = false;
                b.classList.remove('opacity-60', 'cursor-wait');
            });
            document.querySelectorAll('form[data-confirmed]').forEach(function (f) { delete f.dataset.confirmed; });
        });
    })();
    </script>
</body>
</html>
