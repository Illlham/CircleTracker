<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CircleTracker') — Inventaris Komunitas</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 min-h-screen flex flex-col">
    @auth
    @php
        $navKomunitas = $komunitas ?? (request()->route('komunitas') instanceof \App\Models\Komunitas ? request()->route('komunitas') : null);
        $isPengurusNav = $navKomunitas ? Auth::user()->isAdminDi($navKomunitas) : false;
    @endphp
    <nav class="bg-indigo-700 text-white shadow-sm sticky top-0 z-50">
        <div class="max-w-5xl mx-auto px-4 py-3">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0">
                    <a href="{{ route('beranda') }}" class="font-bold text-lg tracking-tight shrink-0">
                        CircleTracker
                    </a>
                    @if($navKomunitas)
                        <span class="hidden sm:inline-block text-xs bg-indigo-900/80 text-indigo-100 px-2.5 py-0.5 rounded-full truncate max-w-[180px]">
                            {{ $navKomunitas->nama_komunitas }}
                        </span>
                    @endif
                </div>

                <div class="flex items-center gap-2 sm:gap-3 text-sm">
                    <div class="hidden sm:flex items-center gap-1.5">
                        <a href="{{ route('beranda') }}"
                           class="px-2.5 py-1 rounded-md transition {{ request()->routeIs('beranda') ? 'bg-indigo-800 font-semibold' : 'hover:bg-indigo-600' }}">
                            Beranda
                        </a>

                        @if($navKomunitas)
                            <a href="{{ route('komunitas.show', $navKomunitas) }}"
                               class="px-2.5 py-1 rounded-md transition {{ request()->routeIs('komunitas.show', 'barang.*') ? 'bg-indigo-800 font-semibold' : 'hover:bg-indigo-600' }}">
                                Katalog
                            </a>
                            <a href="{{ route('transaksi.index', $navKomunitas) }}"
                               class="px-2.5 py-1 rounded-md transition {{ request()->routeIs('transaksi.*') ? 'bg-indigo-800 font-semibold' : 'hover:bg-indigo-600' }}">
                                Peminjaman
                            </a>
                            @if($isPengurusNav)
                                <a href="{{ route('komunitas.kelola', $navKomunitas) }}"
                                   class="px-2.5 py-1 rounded-md transition {{ request()->routeIs('komunitas.kelola') ? 'bg-indigo-800 font-semibold' : 'hover:bg-indigo-600' }}">
                                    Kelola Komunitas
                                </a>
                            @endif
                        @endif

                        <a href="{{ route('profil.edit') }}"
                           class="px-2.5 py-1 rounded-md transition {{ request()->routeIs('profil.*') ? 'bg-indigo-800 font-semibold' : 'hover:bg-indigo-600' }}">
                            Profil
                        </a>
                    </div>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="bg-rose-500 hover:bg-rose-600 px-3 py-1.5 rounded-lg text-xs font-semibold transition">
                            Keluar
                        </button>
                    </form>
                </div>
            </div>

            <div class="sm:hidden flex items-center gap-1.5 mt-2.5 pt-2 border-t border-indigo-600/60 overflow-x-auto text-xs">
                <a href="{{ route('beranda') }}"
                   class="shrink-0 px-3 py-1.5 rounded-full transition {{ request()->routeIs('beranda') ? 'bg-white text-indigo-700 font-semibold' : 'bg-indigo-800/70 text-indigo-100' }}">
                    Beranda
                </a>
                @if($navKomunitas)
                    <a href="{{ route('komunitas.show', $navKomunitas) }}"
                       class="shrink-0 px-3 py-1.5 rounded-full transition {{ request()->routeIs('komunitas.show', 'barang.*') ? 'bg-white text-indigo-700 font-semibold' : 'bg-indigo-800/70 text-indigo-100' }}">
                        Katalog
                    </a>
                    <a href="{{ route('transaksi.index', $navKomunitas) }}"
                       class="shrink-0 px-3 py-1.5 rounded-full transition {{ request()->routeIs('transaksi.*') ? 'bg-white text-indigo-700 font-semibold' : 'bg-indigo-800/70 text-indigo-100' }}">
                        Peminjaman
                    </a>
                    @if($isPengurusNav)
                        <a href="{{ route('komunitas.kelola', $navKomunitas) }}"
                           class="shrink-0 px-3 py-1.5 rounded-full transition {{ request()->routeIs('komunitas.kelola') ? 'bg-white text-indigo-700 font-semibold' : 'bg-indigo-800/70 text-indigo-100' }}">
                            Kelola Komunitas
                        </a>
                    @endif
                @endif
                <a href="{{ route('profil.edit') }}"
                   class="shrink-0 px-3 py-1.5 rounded-full transition {{ request()->routeIs('profil.*') ? 'bg-white text-indigo-700 font-semibold' : 'bg-indigo-800/70 text-indigo-100' }}">
                    Profil
                </a>
            </div>
        </div>
    </nav>
    @endauth

    <main class="flex-1 max-w-5xl w-full mx-auto px-4 py-5 sm:py-6">
        @if(session('success'))
            <div class="mb-4 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
