<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Futcanza — Telaga Futsal')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 flex flex-col antialiased">
    <header class="sticky top-0 z-40 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <div class="flex h-16 items-center justify-between gap-4" x-data="{ menuTerbuka: false }">
                <a href="{{ route('beranda') }}" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-600 text-white font-bold shadow-sm">
                        F
                    </span>
                    <div>
                        <div class="text-base font-bold leading-tight text-slate-900">FUTCANZA</div>
                        <div class="text-[11px] font-medium text-emerald-700">Telaga Futsal</div>
                    </div>
                </a>

                <nav class="hidden md:flex items-center gap-6 text-sm font-medium">
                    <a href="{{ route('beranda') }}" class="{{ request()->routeIs('beranda') ? 'text-emerald-700 font-semibold' : 'text-slate-600 hover:text-slate-900' }}">Beranda</a>
                    <a href="{{ route('lapangan.index') }}" class="{{ request()->routeIs('lapangan.*') ? 'text-emerald-700 font-semibold' : 'text-slate-600 hover:text-slate-900' }}">Daftar Lapangan & Jadwal</a>

                    @auth
                        @if (auth()->user()->adalahPelanggan())
                            <a href="{{ route('pelanggan.reservasi.index') }}" class="{{ request()->routeIs('pelanggan.reservasi.*') ? 'text-emerald-700 font-semibold' : 'text-slate-600 hover:text-slate-900' }}">Reservasi Saya</a>
                        @elseif (auth()->user()->adalahAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="text-emerald-700 font-semibold">Panel Admin</a>
                        @elseif (auth()->user()->adalahPemilik())
                            <a href="{{ route('pemilik.laporan.pendapatan') }}" class="text-emerald-700 font-semibold">Panel Pemilik</a>
                        @endif
                    @endauth
                </nav>

                <div class="hidden md:flex items-center gap-3">
                    @auth
                        <span class="text-xs text-slate-500">Halo, <strong class="text-slate-800">{{ auth()->user()->nama }}</strong></span>
                        <form method="POST" action="{{ route('keluar') }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                Keluar
                            </button>
                        </form>
                    @else
                        <a href="{{ route('masuk') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Masuk</a>
                        <a href="{{ route('daftar') }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">Daftar</a>
                    @endauth
                </div>

                <!-- Tombol menu mobile -->
                <button type="button" @click="menuTerbuka = !menuTerbuka" class="md:hidden inline-flex items-center justify-center rounded-lg p-2 text-slate-600 hover:bg-slate-100" aria-label="Menu">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>

                <!-- Drawer mobile -->
                <div x-show="menuTerbuka" x-cloak @click.away="menuTerbuka = false" class="absolute left-0 right-0 top-16 border-b border-slate-200 bg-white px-4 py-4 shadow-lg md:hidden">
                    <div class="flex flex-col gap-3 text-sm font-medium">
                        <a href="{{ route('beranda') }}" class="py-1 {{ request()->routeIs('beranda') ? 'text-emerald-700 font-semibold' : 'text-slate-700' }}">Beranda</a>
                        <a href="{{ route('lapangan.index') }}" class="py-1 {{ request()->routeIs('lapangan.*') ? 'text-emerald-700 font-semibold' : 'text-slate-700' }}">Daftar Lapangan & Jadwal</a>
                        @auth
                            @if (auth()->user()->adalahPelanggan())
                                <a href="{{ route('pelanggan.reservasi.index') }}" class="py-1 text-slate-700">Reservasi Saya</a>
                            @elseif (auth()->user()->adalahAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="py-1 text-emerald-700 font-semibold">Panel Admin</a>
                            @elseif (auth()->user()->adalahPemilik())
                                <a href="{{ route('pemilik.laporan.pendapatan') }}" class="py-1 text-emerald-700 font-semibold">Panel Pemilik</a>
                            @endif
                            <hr class="border-slate-200">
                            <div class="flex items-center justify-between pt-1">
                                <span class="text-xs text-slate-500">{{ auth()->user()->nama }}</span>
                                <form method="POST" action="{{ route('keluar') }}">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700">Keluar</button>
                                </form>
                            </div>
                        @else
                            <hr class="border-slate-200">
                            <div class="flex gap-2 pt-1">
                                <a href="{{ route('masuk') }}" class="flex-1 rounded-lg border border-slate-300 py-2 text-center font-semibold text-slate-700">Masuk</a>
                                <a href="{{ route('daftar') }}" class="flex-1 rounded-lg bg-emerald-600 py-2 text-center font-semibold text-white">Daftar</a>
                            </div>
                        @endauth
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-1">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 pt-5">
            @include('components.flash-messages')
        </div>
        @yield('content')
    </main>

    <footer class="mt-12 border-t border-slate-200 bg-white py-6">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-500">
            <div>&copy; {{ date('Y') }} Futcanza — Sistem Informasi Reservasi Lapangan Telaga Futsal.</div>
            <div>Jam Operasional: Setiap Hari 08:00 – 23:00 WIB</div>
        </div>
    </footer>

    @include('components.app-scripts')
    @stack('scripts')
</body>
</html>
