<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Pengelola - Futcanza')</title>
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
<body class="min-h-screen bg-[#F1F5F2] text-slate-800 antialiased" x-data="{ sidebarTerbuka: false }">
    <div class="flex min-h-screen">
        <!-- Overlay mobile -->
        <div x-show="sidebarTerbuka" x-cloak @click="sidebarTerbuka = false" class="fixed inset-0 z-40 bg-[#061712]/60 lg:hidden"></div>

        <!-- Sidebar -->
        <aside :class="sidebarTerbuka ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col bg-[#0B241E] text-slate-200 transition-transform duration-200 lg:static">
            <div class="flex h-16 items-center gap-3 border-b border-white/10 px-5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-400 font-display text-2xl font-bold text-[#062018]">F</span>
                <div>
                    <div class="font-display text-xl font-bold leading-none tracking-wide text-white">FUTCANZA</div>
                    <div class="mt-1 text-[11px] text-emerald-200/70">
                        {{ auth()->user()->adalahPemilik() ? 'Panel Pemilik (baca-saja)' : 'Panel Admin Telaga Futsal' }}
                    </div>
                </div>
            </div>

            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
                @if (auth()->user()->adalahAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.dashboard') ? 'border border-emerald-300/20 bg-emerald-400/15 font-semibold text-emerald-200' : 'text-emerald-50/70 hover:bg-white/5 hover:text-white' }}">
                        <span>Dashboard</span>
                    </a>
                    <div class="px-3 pb-1 pt-4 text-[11px] font-semibold text-emerald-100/45">Operasional</div>
                    <a href="{{ route('admin.reservasi.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.reservasi.*') ? 'border border-emerald-300/20 bg-emerald-400/15 font-semibold text-emerald-200' : 'text-emerald-50/70 hover:bg-white/5 hover:text-white' }}">
                        <span>Kelola Reservasi</span>
                    </a>
                    <a href="{{ route('admin.pengajuan.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.pengajuan.*') ? 'border border-emerald-300/20 bg-emerald-400/15 font-semibold text-emerald-200' : 'text-emerald-50/70 hover:bg-white/5 hover:text-white' }}">
                        <span>Pengajuan Perubahan</span>
                    </a>
                    <a href="{{ route('admin.pelanggan.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.pelanggan.*') ? 'border border-emerald-300/20 bg-emerald-400/15 font-semibold text-emerald-200' : 'text-emerald-50/70 hover:bg-white/5 hover:text-white' }}">
                        <span>Data Pelanggan</span>
                    </a>
                    <a href="{{ route('admin.lapangan.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.lapangan.*') || request()->routeIs('admin.jam-operasional.*') || request()->routeIs('admin.tarif.*') ? 'border border-emerald-300/20 bg-emerald-400/15 font-semibold text-emerald-200' : 'text-emerald-50/70 hover:bg-white/5 hover:text-white' }}">
                        <span>Lapangan &amp; Tarif</span>
                    </a>
                    <a href="{{ route('admin.pengaturan.edit') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('admin.pengaturan.*') ? 'border border-emerald-300/20 bg-emerald-400/15 font-semibold text-emerald-200' : 'text-emerald-50/70 hover:bg-white/5 hover:text-white' }}">
                        <span>Pengaturan Sistem</span>
                    </a>
                @elseif (auth()->user()->adalahPemilik())
                    <div class="px-3 pb-1 pt-1 text-[11px] font-semibold text-emerald-100/45">Laporan (baca-saja)</div>
                    <a href="{{ route('pemilik.laporan.pendapatan') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('pemilik.laporan.pendapatan') ? 'border border-emerald-300/20 bg-emerald-400/15 font-semibold text-emerald-200' : 'text-emerald-50/70 hover:bg-white/5 hover:text-white' }}">
                        <span>Pendapatan</span>
                    </a>
                    <a href="{{ route('pemilik.laporan.reservasi') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('pemilik.laporan.reservasi') ? 'border border-emerald-300/20 bg-emerald-400/15 font-semibold text-emerald-200' : 'text-emerald-50/70 hover:bg-white/5 hover:text-white' }}">
                        <span>Reservasi</span>
                    </a>
                    <a href="{{ route('pemilik.okupansi.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('pemilik.okupansi.*') ? 'border border-emerald-300/20 bg-emerald-400/15 font-semibold text-emerald-200' : 'text-emerald-50/70 hover:bg-white/5 hover:text-white' }}">
                        <span>Okupansi &amp; Jam Ramai</span>
                    </a>
                    <a href="{{ route('pemilik.perbandingan') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 transition {{ request()->routeIs('pemilik.perbandingan') ? 'border border-emerald-300/20 bg-emerald-400/15 font-semibold text-emerald-200' : 'text-emerald-50/70 hover:bg-white/5 hover:text-white' }}">
                        <span>Perbandingan Periode</span>
                    </a>
                @endif

                <div class="px-3 pb-1 pt-4 text-[11px] font-semibold text-emerald-100/45">Umum</div>
                <a href="{{ route('lapangan.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-emerald-50/70 transition hover:bg-white/5 hover:text-white">
                    <span>Lihat Jadwal Publik</span>
                </a>
            </nav>

            <div class="border-t border-white/10 p-4 text-xs">
                <div class="font-semibold text-white">{{ auth()->user()->nama }}</div>
                <div class="mb-3 text-emerald-100/50">{{ auth()->user()->email }}</div>
                <form method="POST" action="{{ route('keluar') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-lg border border-white/15 bg-white/5 px-3 py-2 font-semibold text-emerald-50 transition hover:bg-white/10">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Konten utama -->
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="flex h-16 items-center justify-between border-b border-[#DCE7E1] bg-white/90 px-4 backdrop-blur sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarTerbuka = !sidebarTerbuka" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Buka sidebar">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <h1 class="truncate font-display text-2xl font-bold tracking-tight text-[#0B241E] sm:text-[28px]">@yield('header', 'Panel Pengelola')</h1>
                </div>
                <div class="hidden text-xs text-slate-500 sm:block">
                    {{ \App\Support\Format::tanggalHari(now()) }}
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-6">
                @include('components.flash-messages')
                @yield('content')
            </main>
        </div>
    </div>

    @include('components.app-scripts')
    @stack('scripts')
</body>
</html>
