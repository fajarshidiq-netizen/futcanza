<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Futcanza | Reservasi Lapangan Telaga Futsal')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
                        display: ['"Barlow Condensed"', '"Arial Narrow"', 'sans-serif'],
                    },
                },
            },
        };
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        body { font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif; }
        [x-cloak] { display: none !important; }
        .tabular-nums { font-variant-numeric: tabular-nums; }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible, textarea:focus-visible {
            outline: 2px solid #0E7A5F;
            outline-offset: 2px;
        }
    </style>
    @stack('styles')
</head>
<body class="flex min-h-screen flex-col bg-[#F1F5F2] text-slate-800 antialiased">
    <header class="sticky top-0 z-40 border-b border-[#DCE7E1] bg-[#F1F5F2]/95 backdrop-blur">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex h-16 items-center justify-between gap-4" x-data="{ menuTerbuka: false }">
                <a href="{{ route('beranda') }}" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0B241E] font-display text-2xl font-bold leading-none text-emerald-300">F</span>
                    <div>
                        <div class="font-display text-xl font-bold leading-none tracking-wide text-[#0B241E]">FUTCANZA</div>
                        <div class="mt-1 text-[11px] font-medium text-emerald-800/70">Telaga Futsal</div>
                    </div>
                </a>

                <nav class="hidden items-center gap-7 text-sm font-medium md:flex">
                    <a href="{{ route('beranda') }}" class="{{ request()->routeIs('beranda') ? 'font-semibold text-[#0B241E]' : 'text-slate-600 hover:text-[#0B241E]' }}">Beranda</a>
                    <a href="{{ route('lapangan.index') }}" class="{{ request()->routeIs('lapangan.*') ? 'font-semibold text-[#0B241E]' : 'text-slate-600 hover:text-[#0B241E]' }}">Jadwal lapangan</a>

                    @auth
                        @if (auth()->user()->adalahPelanggan())
                            <a href="{{ route('pelanggan.reservasi.index') }}" class="{{ request()->routeIs('pelanggan.*') ? 'font-semibold text-[#0B241E]' : 'text-slate-600 hover:text-[#0B241E]' }}">Reservasi saya</a>
                        @elseif (auth()->user()->adalahAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="font-semibold text-[#0B241E]">Panel admin</a>
                        @elseif (auth()->user()->adalahPemilik())
                            <a href="{{ route('pemilik.laporan.pendapatan') }}" class="font-semibold text-[#0B241E]">Panel pemilik</a>
                        @endif
                    @endauth
                </nav>

                <div class="hidden items-center gap-2 md:flex">
                    @auth
                        <span class="mr-1 text-xs text-slate-500">Halo, <strong class="text-[#0B241E]">{{ auth()->user()->nama }}</strong></span>
                        <form method="POST" action="{{ route('keluar') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-[#CBDAD3] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:border-emerald-400 hover:text-emerald-800">
                                Keluar
                            </button>
                        </form>
                    @else
                        <a href="{{ route('masuk') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 transition hover:bg-white hover:text-[#0B241E]">Masuk</a>
                        <a href="{{ route('daftar') }}" class="rounded-lg bg-[#0B241E] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#123A30]">Daftar</a>
                    @endauth
                </div>

                <button type="button" @click="menuTerbuka = !menuTerbuka" class="inline-flex items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-white md:hidden" aria-label="Buka menu">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <div x-show="menuTerbuka" x-cloak @click.away="menuTerbuka = false" class="absolute left-0 right-0 top-16 border-b border-[#DCE7E1] bg-[#F1F5F2] px-4 py-4 shadow-lg md:hidden">
                    <div class="flex flex-col gap-3 text-sm font-medium">
                        <a href="{{ route('beranda') }}" class="py-1 {{ request()->routeIs('beranda') ? 'font-semibold text-[#0B241E]' : 'text-slate-700' }}">Beranda</a>
                        <a href="{{ route('lapangan.index') }}" class="py-1 {{ request()->routeIs('lapangan.*') ? 'font-semibold text-[#0B241E]' : 'text-slate-700' }}">Jadwal lapangan</a>
                        @auth
                            @if (auth()->user()->adalahPelanggan())
                                <a href="{{ route('pelanggan.reservasi.index') }}" class="py-1 text-slate-700">Reservasi saya</a>
                            @elseif (auth()->user()->adalahAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="py-1 font-semibold text-[#0B241E]">Panel admin</a>
                            @elseif (auth()->user()->adalahPemilik())
                                <a href="{{ route('pemilik.laporan.pendapatan') }}" class="py-1 font-semibold text-[#0B241E]">Panel pemilik</a>
                            @endif
                            <hr class="border-[#DCE7E1]">
                            <div class="flex items-center justify-between pt-1">
                                <span class="text-xs text-slate-500">{{ auth()->user()->nama }}</span>
                                <form method="POST" action="{{ route('keluar') }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-[#CBDAD3] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">Keluar</button>
                                </form>
                            </div>
                        @else
                            <hr class="border-[#DCE7E1]">
                            <div class="flex gap-2 pt-1">
                                <a href="{{ route('masuk') }}" class="flex-1 rounded-lg border border-[#CBDAD3] bg-white py-2 text-center font-semibold text-slate-700">Masuk</a>
                                <a href="{{ route('daftar') }}" class="flex-1 rounded-lg bg-[#0B241E] py-2 text-center font-semibold text-white">Daftar</a>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-1">
        <div class="mx-auto max-w-6xl px-4 pt-5 sm:px-6">
            @include('components.flash-messages')
        </div>
        @yield('content')
    </main>

    <footer class="relative mt-12 overflow-hidden bg-[#0B241E] py-8 text-emerald-50/70">
        <svg class="pointer-events-none absolute -right-10 -top-10 h-64 w-64 text-emerald-300/10" viewBox="0 0 256 256" fill="none" aria-hidden="true">
            <rect x="1" y="1" width="254" height="254" rx="18" stroke="currentColor" stroke-width="2"/>
            <line x1="128" y1="1" x2="128" y2="255" stroke="currentColor" stroke-width="2"/>
            <circle cx="128" cy="128" r="44" stroke="currentColor" stroke-width="2"/>
            <rect x="1" y="62" width="40" height="132" stroke="currentColor" stroke-width="2"/>
            <rect x="215" y="62" width="40" height="132" stroke="currentColor" stroke-width="2"/>
        </svg>

        <div class="relative mx-auto flex max-w-6xl flex-col gap-4 px-4 text-xs sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <div class="font-display text-lg font-bold tracking-wide text-white">FUTCANZA</div>
                <div class="mt-1">&copy; {{ date('Y') }} Futcanza. Sistem reservasi lapangan Telaga Futsal.</div>
            </div>
            <div class="flex flex-wrap gap-x-5 gap-y-1">
                <a href="{{ route('lapangan.index') }}" class="transition hover:text-white">Jadwal lapangan</a>
                <a href="{{ route('masuk') }}" class="transition hover:text-white">Masuk</a>
                <a href="{{ route('daftar') }}" class="transition hover:text-white">Daftar</a>
            </div>
        </div>
    </footer>

    @include('components.app-scripts')
    @stack('scripts')
</body>
</html>
