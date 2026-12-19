@extends('layouts.app')

@section('title', 'Futcanza | Reservasi Lapangan Telaga Futsal')

@section('content')
<section class="relative overflow-hidden bg-[#0B241E] text-white">
    <svg class="pointer-events-none absolute -right-24 top-1/2 h-[560px] w-[560px] -translate-y-1/2 text-emerald-300/10" viewBox="0 0 560 560" fill="none" aria-hidden="true">
        <rect x="1" y="1" width="558" height="558" rx="34" stroke="currentColor" stroke-width="3"/>
        <line x1="280" y1="1" x2="280" y2="559" stroke="currentColor" stroke-width="3"/>
        <circle cx="280" cy="280" r="92" stroke="currentColor" stroke-width="3"/>
        <circle cx="280" cy="280" r="6" fill="currentColor"/>
        <rect x="1" y="150" width="86" height="260" stroke="currentColor" stroke-width="3"/>
        <rect x="473" y="150" width="86" height="260" stroke="currentColor" stroke-width="3"/>
    </svg>

    <div class="relative mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
        <div class="grid gap-10 lg:grid-cols-12 lg:items-center">
            <div class="space-y-5 lg:col-span-7">
                <p class="text-sm font-medium text-emerald-200/80">Reservasi lapangan Telaga Futsal</p>

                <h1 class="font-display text-5xl font-bold leading-[0.95] tracking-tight sm:text-6xl lg:text-7xl">
                    Cek jam kosong,<br>pesan lapangan,<br>langsung main.
                </h1>

                <p class="max-w-xl text-base leading-relaxed text-emerald-50/80 sm:text-lg">
                    Lihat slot yang masih terbuka untuk tanggal pilihan, tentukan jam dan lama sewa, lalu kunci jadwal tim dengan DP {{ $persentaseDp }}%. Pembayaran QRIS, sisanya dilunasi di lokasi.
                </p>

                <div class="flex flex-wrap gap-3 pt-1">
                    <a href="{{ route('lapangan.index') }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-400 px-5 py-3 text-sm font-bold text-[#062018] transition hover:bg-emerald-300">
                        Lihat jadwal lapangan
                    </a>
                    @guest
                        <a href="{{ route('daftar') }}" class="inline-flex items-center justify-center rounded-xl border border-white/25 bg-white/5 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/15">
                            Buat akun pelanggan
                        </a>
                    @endguest
                </div>

                <dl class="flex flex-wrap gap-x-8 gap-y-2 border-t border-white/10 pt-4 text-xs text-emerald-100/65">
                    <div class="flex items-baseline gap-1.5">
                        <dt class="font-medium">DP</dt>
                        <dd class="font-display text-lg font-bold text-white tabular-nums">{{ $persentaseDp }}%</dd>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <dt class="font-medium">Pembayaran</dt>
                        <dd class="font-display text-lg font-bold text-white">QRIS</dd>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <dt class="font-medium">Konfirmasi</dt>
                        <dd class="font-display text-lg font-bold text-white">Otomatis</dd>
                    </div>
                </dl>
            </div>

            <div class="lg:col-span-5">
                <form action="{{ route('lapangan.index') }}" method="GET" class="space-y-4 rounded-2xl border border-[#DCE7E1] bg-[#F7FAF8] p-5 text-slate-800 shadow-xl sm:p-6">
                    <div>
                        <h2 class="font-display text-2xl font-bold text-[#0B241E]">Cari jadwal cepat</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Pilih tanggal main, lalu lihat lapangan yang cocok.</p>
                    </div>
                    <div>
                        <label for="tanggal" class="block text-xs font-medium text-slate-600">Tanggal main</label>
                        <input
                            id="tanggal"
                            name="tanggal"
                            type="date"
                            min="{{ now()->toDateString() }}"
                            value="{{ now()->toDateString() }}"
                            class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] bg-white px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                        >
                    </div>
                    <div>
                        <label for="kategori_jam" class="block text-xs font-medium text-slate-600">Kategori jam</label>
                        <select id="kategori_jam" name="kategori_jam" class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] bg-white px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                            <option value="">Semua kategori</option>
                            <option value="biasa">Jam biasa (siang/sore)</option>
                            <option value="sibuk">Jam sibuk (malam)</option>
                        </select>
                    </div>
                    <x-btn-primary class="w-full" loadingText="Mencari...">
                        Cari lapangan tersedia
                    </x-btn-primary>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
    <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="font-display text-3xl font-bold text-[#0B241E]">Lapangan Telaga Futsal</h2>
            <p class="mt-1 text-sm text-slate-500">Pilih lapangan, lalu cek slot jam yang masih kosong.</p>
        </div>
        <a href="{{ route('lapangan.index') }}" class="text-sm font-semibold text-emerald-800 hover:underline">Lihat semua lapangan</a>
    </div>

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($lapanganAktif as $lapangan)
            @php
                $tarifMin = $lapangan->tarif->min('tarif_per_jam');
                $tarifMax = $lapangan->tarif->max('tarif_per_jam');
            @endphp
            <article class="flex flex-col overflow-hidden rounded-2xl border border-[#DCE7E1] bg-white transition hover:border-emerald-300">
                <div class="relative aspect-video w-full overflow-hidden bg-[#E3ECE7]">
                    @if ($lapangan->urlFoto())
                        <img src="{{ $lapangan->urlFoto() }}" alt="{{ $lapangan->nama_lapangan }}" class="h-full w-full object-cover">
                    @else
                        <img src="{{ asset('images/futsal-telaga.svg') }}" alt="Ilustrasi pemain futsal di Telaga Futsal" class="h-full w-full object-cover">
                    @endif
                </div>
                <div class="flex flex-1 flex-col p-5">
                    <h3 class="font-display text-2xl font-bold leading-tight text-[#0B241E]">{{ $lapangan->nama_lapangan }}</h3>
                    <p class="mt-1.5 line-clamp-2 flex-1 text-sm text-slate-600">
                        {{ $lapangan->deskripsi ?? 'Lapangan futsal siap pakai untuk latihan maupun pertandingan.' }}
                    </p>
                    <div class="mt-4 flex items-center justify-between gap-3 border-t border-[#E9F0EC] pt-4">
                        <div>
                            <div class="text-[11px] font-medium text-slate-500">Tarif per jam</div>
                            <div class="text-sm font-bold text-emerald-800 tabular-nums">
                                @if ($tarifMin !== null)
                                    {{ \App\Support\Format::rupiah($tarifMin) }}
                                    @if ($tarifMax > $tarifMin)
                                        <span class="text-slate-400">s.d.</span> {{ \App\Support\Format::rupiah($tarifMax) }}
                                    @endif
                                @else
                                    Hubungi admin
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('lapangan.jadwal', ['lapangan' => $lapangan->id_lapangan, 'tanggal' => now()->toDateString()]) }}"
                           class="shrink-0 rounded-lg bg-[#0B241E] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#123A30]">
                            Cek jadwal
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-[#CBDAD3] bg-white p-10 text-center text-sm text-slate-500">
                Belum ada lapangan aktif yang tersedia saat ini.
            </div>
        @endforelse
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 pb-8 sm:px-6">
    <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6 sm:p-8">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-2">
            <h2 class="font-display text-3xl font-bold text-[#0B241E]">Dari cek jadwal sampai kick-off</h2>
            <p class="text-xs text-slate-500">Empat langkah, tanpa telepon bolak-balik.</p>
        </div>
        <ol class="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
            <li class="rounded-xl border border-[#E3ECE7] bg-[#F7FAF8] p-4">
                <div class="font-display text-3xl font-bold leading-none text-emerald-700">1</div>
                <div class="mt-2 font-semibold text-[#0B241E]">Pilih jadwal</div>
                <p class="mt-1 text-slate-600">Pilih tanggal, lapangan, jam mulai, dan lama sewa dari slot berstatus tersedia.</p>
            </li>
            <li class="rounded-xl border border-[#E3ECE7] bg-[#F7FAF8] p-4">
                <div class="font-display text-3xl font-bold leading-none text-emerald-700">2</div>
                <div class="mt-2 font-semibold text-[#0B241E]">Tinjau ringkasan</div>
                <p class="mt-1 text-slate-600">Periksa rincian tarif per jam dan total biaya, lalu pilih bayar DP atau lunas.</p>
            </li>
            <li class="rounded-xl border border-[#E3ECE7] bg-[#F7FAF8] p-4">
                <div class="font-display text-3xl font-bold leading-none text-emerald-700">3</div>
                <div class="mt-2 font-semibold text-[#0B241E]">Bayar dengan QRIS</div>
                <p class="mt-1 text-slate-600">Selesaikan pembayaran QRIS. Reservasi dikonfirmasi otomatis setelah pembayaran berhasil.</p>
            </li>
            <li class="rounded-xl border border-[#E3ECE7] bg-[#F7FAF8] p-4">
                <div class="font-display text-3xl font-bold leading-none text-emerald-700">4</div>
                <div class="mt-2 font-semibold text-[#0B241E]">Datang dan bermain</div>
                <p class="mt-1 text-slate-600">Tunjukkan kode reservasi di Telaga Futsal. Bila memilih DP, lunasi sisanya di lokasi.</p>
            </li>
        </ol>
    </div>
</section>
@endsection
