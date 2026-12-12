@extends('layouts.app')

@section('title', 'Futcanza — Reservasi Lapangan Telaga Futsal')

@section('content')
<section class="bg-gradient-to-br from-emerald-900 via-emerald-800 to-slate-900 text-white">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 py-12 sm:py-16">
        <div class="grid gap-8 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-7 space-y-5">
                <span class="inline-flex items-center rounded-full bg-emerald-500/20 px-3 py-1 text-xs font-semibold text-emerald-200 ring-1 ring-emerald-400/30">
                    Telaga Futsal — Sistem Reservasi Online
                </span>
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                    Cek Jadwal &amp; Pesan Lapangan Futsal Lebih Cepat
                </h1>
                <p class="text-base sm:text-lg text-emerald-100/90 max-w-2xl">
                    Lihat ketersediaan slot secara langsung, pilih jam bermain yang sesuai, dan amankan jadwal tim Anda cukup dengan DP {{ $persentaseDp }}%.
                </p>
                <div class="flex flex-wrap gap-3 pt-1">
                    <a href="{{ route('lapangan.index') }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-500 px-5 py-3 text-sm font-bold text-white shadow-lg transition hover:bg-emerald-400">
                        Lihat Jadwal Lapangan
                    </a>
                    @guest
                        <a href="{{ route('daftar') }}" class="inline-flex items-center justify-center rounded-xl border border-white/25 bg-white/10 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/20">
                            Daftar Akun Pelanggan
                        </a>
                    @endguest
                </div>
            </div>

            <div class="lg:col-span-5">
                <form action="{{ route('lapangan.index') }}" method="GET" class="rounded-2xl bg-white p-5 sm:p-6 text-slate-800 shadow-xl space-y-4">
                    <h2 class="text-base font-bold text-slate-900">Cari Jadwal Cepat</h2>
                    <div>
                        <label for="tanggal" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal Main</label>
                        <input
                            id="tanggal"
                            name="tanggal"
                            type="date"
                            min="{{ now()->toDateString() }}"
                            value="{{ now()->toDateString() }}"
                            class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                        >
                    </div>
                    <div>
                        <label for="kategori_jam" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori Jam</label>
                        <select id="kategori_jam" name="kategori_jam" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                            <option value="">Semua Kategori Jam</option>
                            <option value="biasa">Jam Biasa (Siang/Sore)</option>
                            <option value="sibuk">Jam Sibuk (Malam)</option>
                        </select>
                    </div>
                    <x-btn-primary class="w-full" loadingText="Mencari...">
                        Cari Lapangan Tersedia
                    </x-btn-primary>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 sm:px-6 py-12">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
        <div>
            <h2 class="text-2xl font-bold text-slate-900">Pilihan Lapangan Telaga Futsal</h2>
            <p class="text-sm text-slate-500">Klik cek jadwal pada lapangan pilihan untuk melihat slot jam kosong.</p>
        </div>
        <a href="{{ route('lapangan.index') }}" class="text-sm font-semibold text-emerald-700 hover:underline">Lihat semua lapangan &rarr;</a>
    </div>

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($lapanganAktif as $lapangan)
            @php
                $tarifMin = $lapangan->tarif->min('tarif_per_jam');
                $tarifMax = $lapangan->tarif->max('tarif_per_jam');
            @endphp
            <div class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:shadow-md">
                <div class="aspect-video w-full bg-slate-200 relative overflow-hidden">
                    @if ($lapangan->urlFoto())
                        <img src="{{ $lapangan->urlFoto() }}" alt="{{ $lapangan->nama_lapangan }}" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-emerald-100 to-emerald-200 text-emerald-800 font-bold text-sm">
                            {{ $lapangan->nama_lapangan }}
                        </div>
                    @endif
                    <div class="absolute top-3 right-3">
                        <x-status-badge status="aktif" />
                    </div>
                </div>
                <div class="flex flex-1 flex-col p-5">
                    <h3 class="text-lg font-bold text-slate-900">{{ $lapangan->nama_lapangan }}</h3>
                    <p class="mt-1.5 text-sm text-slate-600 line-clamp-2 flex-1">
                        {{ $lapangan->deskripsi ?? 'Lapangan futsal siap pakai untuk latihan maupun pertandingan.' }}
                    </p>
                    <div class="mt-4 pt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                        <div>
                            <div class="text-[11px] uppercase tracking-wide text-slate-400 font-semibold">Tarif per jam</div>
                            <div class="text-sm font-bold text-emerald-700">
                                @if ($tarifMin !== null)
                                    {{ \App\Support\Format::rupiah($tarifMin) }}
                                    @if ($tarifMax > $tarifMin)
                                        – {{ \App\Support\Format::rupiah($tarifMax) }}
                                    @endif
                                @else
                                    Hubungi Admin
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('lapangan.jadwal', ['lapangan' => $lapangan->id_lapangan, 'tanggal' => now()->toDateString()]) }}"
                           class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700">
                            Cek Jadwal
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                Belum ada lapangan aktif yang tersedia saat ini.
            </div>
        @endforelse
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 sm:px-6 pb-8">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8">
        <h2 class="text-lg font-bold text-slate-900 mb-4">Alur Pemesanan Mudah</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 text-sm">
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="font-bold text-emerald-700 mb-1">1. Pilih Jadwal</div>
                <p class="text-slate-600">Pilih tanggal main, lapangan, jam mulai, dan lama sewa yang berstatus Tersedia (Hijau).</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="font-bold text-emerald-700 mb-1">2. Konfirmasi Ringkasan</div>
                <p class="text-slate-600">Tinjau rincian tarif per jam, total biaya, nominal DP, dan batas waktu pembayaran.</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="font-bold text-emerald-700 mb-1">3. Transfer DP</div>
                <p class="text-slate-600">Lakukan transfer DP sesuai nominal sebelum batas waktu berakhir agar reservasi tidak batal otomatis.</p>
            </div>
            <div class="rounded-xl bg-slate-50 p-4">
                <div class="font-bold text-emerald-700 mb-1">4. Siap Bermain</div>
                <p class="text-slate-600">Tunjukkan kode reservasi Anda saat datang ke Telaga Futsal dan selesaikan pelunasan di lokasi.</p>
            </div>
        </div>
    </div>
</section>
@endsection
