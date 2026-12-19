@extends('layouts.admin')

@section('title', 'Dashboard Admin - Futcanza')
@section('header', 'Dashboard Operasional')

@section('content')
<div class="space-y-6">
    <section class="relative overflow-hidden rounded-3xl bg-[#0B241E] px-6 py-7 text-white sm:px-8">
        <svg class="pointer-events-none absolute -right-16 top-1/2 h-[460px] w-[460px] -translate-y-1/2 text-emerald-300/10" viewBox="0 0 460 460" fill="none" aria-hidden="true">
            <rect x="1" y="1" width="458" height="458" rx="28" stroke="currentColor" stroke-width="3"/>
            <line x1="230" y1="1" x2="230" y2="459" stroke="currentColor" stroke-width="3"/>
            <circle cx="230" cy="230" r="78" stroke="currentColor" stroke-width="3"/>
            <circle cx="230" cy="230" r="6" fill="currentColor"/>
            <rect x="1" y="120" width="74" height="220" stroke="currentColor" stroke-width="3"/>
            <rect x="385" y="120" width="74" height="220" stroke="currentColor" stroke-width="3"/>
        </svg>

        <div class="relative flex flex-col gap-7">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                <div class="max-w-xl">
                    <p class="text-sm font-medium text-emerald-200/80">Ringkasan hari ini</p>
                    <h2 class="mt-1 font-display text-4xl font-bold leading-none sm:text-5xl">{{ \App\Support\Format::tanggalHari(now()) }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-emerald-50/75">
                        {{ $ringkasan['reservasi_hari_ini'] }} reservasi dijadwalkan hari ini dari {{ $ringkasan['lapangan_aktif'] }} lapangan aktif.
                        @if ($ringkasan['pengajuan_menunggu'] > 0)
                            Ada {{ $ringkasan['pengajuan_menunggu'] }} pengajuan perubahan yang menunggu keputusan.
                        @else
                            Tidak ada pengajuan perubahan yang menunggu keputusan.
                        @endif
                        @if ($ringkasan['qris_menunggu'] > 0)
                            {{ $ringkasan['qris_menunggu'] }} pembayaran QRIS masih menunggu pelunasan.
                        @endif
                    </p>
                </div>
                <div class="flex flex-wrap gap-2.5">
                    <a href="{{ route('admin.reservasi.create') }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-400 px-4 py-2.5 text-sm font-semibold text-[#062018] transition hover:bg-emerald-300">
                        Catat reservasi manual
                    </a>
                    <a href="{{ route('admin.reservasi.index') }}" class="inline-flex items-center justify-center rounded-xl border border-white/20 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10">
                        Kelola reservasi
                    </a>
                </div>
            </div>

            <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-emerald-100/65">Reservasi Hari Ini</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none tabular-nums">{{ $ringkasan['reservasi_hari_ini'] }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-emerald-100/65">Menunggu Pembayaran</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none text-amber-300 tabular-nums">{{ $ringkasan['menunggu_pembayaran'] }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-emerald-100/65">Menunggu Verifikasi</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none text-orange-300 tabular-nums">{{ $ringkasan['menunggu_verifikasi'] }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-emerald-100/65">Pengajuan Menunggu</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none tabular-nums">{{ $ringkasan['pengajuan_menunggu'] }}</dd>
                </div>
            </dl>
        </div>
    </section>

    <section>
        <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-[#0B241E]">Status reservasi</h2>
                <p class="text-xs text-slate-500">Jumlah seluruh reservasi per status, termasuk data lama.</p>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <a href="{{ route('admin.pengajuan.index') }}" class="rounded-lg border border-[#CBDAD3] bg-white px-3 py-1.5 font-semibold text-slate-700 transition hover:border-emerald-300 hover:text-emerald-800">
                    Pengajuan ({{ $ringkasan['pengajuan_menunggu'] }})
                </a>
                <a href="{{ route('admin.pelanggan.index') }}" class="rounded-lg border border-[#CBDAD3] bg-white px-3 py-1.5 font-semibold text-slate-700 transition hover:border-emerald-300 hover:text-emerald-800">
                    Data pelanggan
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            @foreach ($jumlahPerStatus as $status)
                <a href="{{ route('admin.reservasi.index', ['status_reservasi' => $status['kode']]) }}"
                   class="group rounded-2xl border border-[#DCE7E1] bg-white p-4 transition hover:border-emerald-300 hover:shadow-sm">
                    <div class="text-xs font-medium leading-snug text-slate-500">{{ $status['label'] }}</div>
                    <div class="mt-2 font-display text-4xl font-bold leading-none text-[#0B241E] tabular-nums">{{ $status['jumlah'] }}</div>
                    <div class="mt-3 text-[11px] font-semibold text-emerald-700 opacity-0 transition group-hover:opacity-100">Lihat daftar</div>
                </a>
            @endforeach
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <section class="rounded-3xl border border-[#DCE7E1] bg-white p-5 sm:p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-2xl font-bold text-[#0B241E]">Jadwal main hari ini</h2>
                    <p class="text-xs text-slate-500">{{ $reservasiHariIni->count() }} reservasi tercatat untuk tanggal ini.</p>
                </div>
                <a href="{{ route('admin.reservasi.index', ['tanggal' => today()->toDateString()]) }}" class="shrink-0 text-xs font-semibold text-emerald-700 hover:underline">
                    Lihat semua
                </a>
            </div>

            <div class="space-y-2.5">
                @forelse ($reservasiHariIni as $item)
                    <div class="flex items-center gap-4 rounded-2xl border border-[#E3ECE7] bg-[#F8FAF9] px-4 py-3">
                        <div class="w-16 shrink-0 border-r border-[#DCE7E1] pr-3">
                            <div class="font-display text-2xl font-bold leading-none text-[#0B241E] tabular-nums">{{ \App\Support\Format::jam($item->jam_mulai) }}</div>
                            <div class="mt-1 text-[11px] text-slate-500">{{ \App\Support\Format::jam($item->jam_selesai) }} WIB</div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-[#0B241E]">{{ $item->pelanggan->nama_pelanggan }}</div>
                            <div class="truncate text-xs text-slate-500">{{ $item->lapangan->nama_lapangan }} &middot; {{ $item->lama_sewa }} jam</div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-status-badge :status="$item->status_reservasi" />
                            <a href="{{ route('admin.reservasi.show', $item) }}" class="rounded-lg border border-[#CBDAD3] bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:border-emerald-300 hover:text-emerald-800">
                                Detail
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#CBDAD3] px-4 py-8 text-center">
                        <p class="text-sm text-slate-600">Belum ada reservasi untuk hari ini.</p>
                        <a href="{{ route('admin.reservasi.create') }}" class="mt-2 inline-block text-xs font-semibold text-emerald-700 hover:underline">Catat reservasi manual</a>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="rounded-3xl border border-[#DCE7E1] bg-white p-5 sm:p-6">
            <div class="mb-4">
                <h2 class="font-display text-2xl font-bold text-[#0B241E]">Riwayat transaksi terbaru</h2>
                <p class="text-xs text-slate-500">Setiap perubahan status reservasi tercatat di sini.</p>
            </div>

            <div class="space-y-3">
                @forelse ($riwayatTerbaru as $riwayat)
                    <div class="relative border-l-2 border-[#DCE7E1] pl-4">
                        <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-emerald-500"></span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-[#0B241E]">{{ $riwayat->reservasi->kode_reservasi ?? '-' }}</span>
                            <x-status-badge :status="$riwayat->status_sesudah" />
                        </div>
                        <p class="mt-1 text-xs leading-relaxed text-slate-700">{{ $riwayat->keterangan ?? 'Perubahan status reservasi' }}</p>
                        <div class="mt-1 text-[11px] text-slate-400">
                            {{ \App\Support\Format::tanggalWaktu($riwayat->waktu_perubahan) }}
                            <span class="mx-1 text-slate-300">/</span>
                            {{ $riwayat->pengguna ? $riwayat->pengguna->nama : 'Sistem otomatis' }}
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#CBDAD3] px-4 py-8 text-center">
                        <p class="text-sm text-slate-600">Belum ada perubahan status yang tercatat.</p>
                        <p class="mt-1 text-xs text-slate-500">Riwayat muncul setelah reservasi dibuat atau diubah.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
