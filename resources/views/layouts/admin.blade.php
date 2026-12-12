<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Panel Pengelola — Futcanza')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased" x-data="{ sidebarTerbuka: false }">
    <div class="flex min-h-screen">
        <!-- Overlay mobile -->
        <div x-show="sidebarTerbuka" x-cloak @click="sidebarTerbuka = false" class="fixed inset-0 z-40 bg-slate-900/50 lg:hidden"></div>

        <!-- Sidebar -->
        <aside :class="sidebarTerbuka ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
               class="fixed inset-y-0 left-0 z-50 w-64 bg-slate-900 text-slate-200 transition-transform duration-200 lg:static lg:flex lg:flex-col">
            <div class="flex h-16 items-center gap-3 border-b border-slate-800 px-5">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-500 font-bold text-white">F</span>
                <div>
                    <div class="text-sm font-bold text-white">FUTCANZA</div>
                    <div class="text-[11px] text-emerald-400">
                        {{ auth()->user()->adalahPemilik() ? 'Panel Pemilik (Baca-Saja)' : 'Panel Admin Telaga Futsal' }}
                    </div>
                </div>
            </div>

            <nav class="flex-1 space-y-1 px-3 py-4 text-sm">
                @if (auth()->user()->adalahAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Dashboard</span>
                    </a>
                    <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Operasional</div>
                    <a href="{{ route('admin.reservasi.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 {{ request()->routeIs('admin.reservasi.*') ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Kelola Reservasi</span>
                    </a>
                    <a href="{{ route('admin.blokir-slot.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 {{ request()->routeIs('admin.blokir-slot.*') ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Blokir Slot Jadwal</span>
                    </a>
                    <a href="{{ route('admin.lapangan.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 {{ request()->routeIs('admin.lapangan.*') || request()->routeIs('admin.jam-operasional.*') ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Lapangan & Jam Ops</span>
                    </a>
                @elseif (auth()->user()->adalahPemilik())
                    <div class="pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Laporan (Baca-Saja)</div>
                    <a href="{{ route('pemilik.laporan.pendapatan') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 {{ request()->routeIs('pemilik.laporan.pendapatan') ? 'bg-emerald-600 text-white font-semibold' : 'text-slate-300 hover:bg-slate-800' }}">
                        <span>Laporan Pendapatan</span>
                    </a>
                @endif

                <div class="pt-3 pb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Umum</div>
                <a href="{{ route('lapangan.index') }}" class="flex items-center gap-2.5 rounded-lg px-3 py-2.5 text-slate-300 hover:bg-slate-800">
                    <span>Lihat Jadwal Publik</span>
                </a>
            </nav>

            <div class="border-t border-slate-800 p-4 text-xs">
                <div class="font-semibold text-white">{{ auth()->user()->nama }}</div>
                <div class="text-slate-400 mb-3">{{ auth()->user()->email }}</div>
                <form method="POST" action="{{ route('keluar') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-lg border border-slate-700 bg-slate-800 px-3 py-2 font-semibold text-slate-200 hover:bg-slate-700">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>

        <!-- Konten utama -->
        <div class="flex flex-1 flex-col min-w-0">
            <header class="flex h-16 items-center justify-between border-b border-slate-200 bg-white px-4 sm:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" @click="sidebarTerbuka = !sidebarTerbuka" class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden" aria-label="Buka Sidebar">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <h1 class="text-lg font-bold text-slate-900 truncate">@yield('header', 'Panel Pengelola')</h1>
                </div>
                <div class="text-xs text-slate-500 hidden sm:block">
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
