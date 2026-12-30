@extends('layouts.admin')

@section('title', 'Dashboard Admin - Futcanza')
@section('header', 'Dashboard Operasional')

@section('content')
<div class="space-y-6">
    <section class="relative overflow-hidden rounded-3xl bg-[#10233F] px-6 py-7 text-white sm:px-8">
        <svg class="pointer-events-none absolute -right-16 top-1/2 h-[460px] w-[460px] -translate-y-1/2 text-blue-300/10" viewBox="0 0 460 460" fill="none" aria-hidden="true">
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
                    <p class="text-sm font-medium text-blue-200/80">Ringkasan hari ini</p>
                    <h2 class="mt-1 font-display text-4xl font-bold leading-none sm:text-5xl">{{ \App\Support\Format::tanggalHari(now()) }}</h2>
                    <p class="mt-3 text-sm leading-relaxed text-blue-50/75">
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
                    <a href="{{ route('admin.reservasi.create') }}" class="inline-flex items-center justify-center rounded-xl bg-blue-400 px-4 py-2.5 text-sm font-semibold text-[#0A1628] transition hover:bg-blue-300">
                        Catat reservasi manual
                    </a>
                    <a href="{{ route('admin.reservasi.index') }}" class="inline-flex items-center justify-center rounded-xl border border-white/20 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10">
                        Kelola reservasi
                    </a>
                    <a href="{{ route('admin.lapangan.create') }}" class="inline-flex items-center justify-center rounded-xl border border-white/20 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10">
                        + Tambah lapangan
                    </a>
                </div>
            </div>

            <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-blue-100/65">Reservasi Hari Ini</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none tabular-nums">{{ $ringkasan['reservasi_hari_ini'] }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-blue-100/65">Menunggu Pembayaran</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none text-amber-300 tabular-nums">{{ $ringkasan['menunggu_pembayaran'] }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-blue-100/65">Menunggu Verifikasi</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none text-orange-300 tabular-nums">{{ $ringkasan['menunggu_verifikasi'] }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-blue-100/65">Pengajuan Menunggu</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none tabular-nums">{{ $ringkasan['pengajuan_menunggu'] }}</dd>
                </div>
            </dl>
        </div>
    </section>

    <section>
        <div class="mb-3 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="font-display text-2xl font-bold text-[#10233F]">Status reservasi</h2>
                <p class="text-xs text-slate-500">Jumlah seluruh reservasi per status, termasuk data lama.</p>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <a href="{{ route('admin.pengajuan.index') }}" class="rounded-lg border border-[#CBD8E6] bg-white px-3 py-1.5 font-semibold text-slate-700 transition hover:border-blue-300 hover:text-blue-800">
                    Pengajuan ({{ $ringkasan['pengajuan_menunggu'] }})
                </a>
                <a href="{{ route('admin.pelanggan.index') }}" class="rounded-lg border border-[#CBD8E6] bg-white px-3 py-1.5 font-semibold text-slate-700 transition hover:border-blue-300 hover:text-blue-800">
                    Data pelanggan
                </a>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            @foreach ($jumlahPerStatus as $status)
                <a href="{{ route('admin.reservasi.index', ['status_reservasi' => $status['kode']]) }}"
                   class="group rounded-2xl border border-[#DCE5F0] bg-white p-4 transition hover:border-blue-300 hover:shadow-sm">
                    <div class="text-xs font-medium leading-snug text-slate-500">{{ $status['label'] }}</div>
                    <div class="mt-2 font-display text-4xl font-bold leading-none text-[#10233F] tabular-nums">{{ $status['jumlah'] }}</div>
                    <div class="mt-3 text-[11px] font-semibold text-blue-700 opacity-0 transition group-hover:opacity-100">Lihat daftar</div>
                </a>
            @endforeach
        </div>
    </section>

    <section class="rounded-3xl border border-[#DCE5F0] bg-white p-5 sm:p-6">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="font-display text-2xl font-bold text-[#10233F]">Kelola data lapangan (CRUD)</h2>
                <p class="text-xs text-slate-500">
                    Tambah, lihat, ubah, dan nonaktifkan lapangan langsung dari dashboard. Hapus permanen diganti nonaktifkan agar riwayat reservasi tetap utuh.
                </p>
            </div>
            <a href="{{ route('admin.lapangan.create') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-[#10233F] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1B3558]">
                + Tambah lapangan
            </a>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-[#DCE5F0]">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-[#DCE5F0] bg-[#F7FAFD] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Lapangan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Operasional</th>
                        <th class="px-4 py-3">Tarif</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E9F0F8]">
                    @forelse ($daftarLapangan as $lapangan)
                        <tr class="hover:bg-[#F7FAFD]/70">
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-[#10233F]">{{ $lapangan->nama_lapangan }}</div>
                                <div class="mt-0.5 line-clamp-1 max-w-xs text-xs text-slate-500">{{ $lapangan->deskripsi }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <x-status-badge :status="$lapangan->status" />
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">{{ $lapangan->jam_operasional_count }} hari / minggu</td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">{{ $lapangan->tarif_count }} tarif</td>
                            <td class="px-4 py-3.5">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a href="{{ route('admin.tarif.index', $lapangan) }}" class="rounded-lg border border-[#C9D6E5] bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-[#F7FAFD]">
                                        Tarif
                                    </a>
                                    <a href="{{ route('admin.jam-operasional.edit', $lapangan) }}" class="rounded-lg border border-[#C9D6E5] bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-[#F7FAFD]">
                                        Jam
                                    </a>
                                    <a href="{{ route('admin.lapangan.edit', $lapangan) }}" class="rounded-lg border border-[#C9D6E5] bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-[#F7FAFD]">
                                        Ubah
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.lapangan.toggle-status', $lapangan) }}"
                                        @if ($lapangan->status === 'aktif')
                                            data-confirm="Nonaktifkan {{ $lapangan->nama_lapangan }}? Pelanggan tidak bisa memesan lapangan ini sampai diaktifkan kembali."
                                        @endif
                                    >
                                        @csrf
                                        @method('PATCH')
                                        @if ($lapangan->status === 'aktif')
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                                Nonaktifkan
                                            </button>
                                        @else
                                            <button type="submit" class="rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">
                                                Aktifkan
                                            </button>
                                        @endif
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-500">
                                Belum ada data lapangan.
                                <a href="{{ route('admin.lapangan.create') }}" class="font-semibold text-blue-700 hover:underline">Tambah lapangan pertama</a>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.1fr_0.9fr]">
        <section class="rounded-3xl border border-[#DCE5F0] bg-white p-5 sm:p-6">
            <div class="mb-4 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-2xl font-bold text-[#10233F]">Jadwal main hari ini</h2>
                    <p class="text-xs text-slate-500">{{ $reservasiHariIni->count() }} reservasi tercatat untuk tanggal ini.</p>
                </div>
                <a href="{{ route('admin.reservasi.index', ['tanggal' => today()->toDateString()]) }}" class="shrink-0 text-xs font-semibold text-blue-700 hover:underline">
                    Lihat semua
                </a>
            </div>

            <div class="space-y-2.5">
                @forelse ($reservasiHariIni as $item)
                    <div class="flex items-center gap-4 rounded-2xl border border-[#E4ECF5] bg-[#F8FAFD] px-4 py-3">
                        <div class="w-16 shrink-0 border-r border-[#DCE5F0] pr-3">
                            <div class="font-display text-2xl font-bold leading-none text-[#10233F] tabular-nums">{{ \App\Support\Format::jam($item->jam_mulai) }}</div>
                            <div class="mt-1 text-[11px] text-slate-500">{{ \App\Support\Format::jam($item->jam_selesai) }} WIB</div>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-sm font-semibold text-[#10233F]">{{ $item->pelanggan->nama_pelanggan }}</div>
                            <div class="truncate text-xs text-slate-500">{{ $item->lapangan->nama_lapangan }} &middot; {{ $item->lama_sewa }} jam</div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <x-status-badge :status="$item->status_reservasi" />
                            <a href="{{ route('admin.reservasi.show', $item) }}" class="rounded-lg border border-[#CBD8E6] bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:border-blue-300 hover:text-blue-800">
                                Detail
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="rounded-2xl border border-dashed border-[#CBD8E6] px-4 py-8 text-center">
                        <p class="text-sm text-slate-600">Belum ada reservasi untuk hari ini.</p>
                        <a href="{{ route('admin.reservasi.create') }}" class="mt-2 inline-block text-xs font-semibold text-blue-700 hover:underline">Catat reservasi manual</a>
                    </div>
                @endforelse
            </div>
        </section>

        <section class="rounded-3xl border border-[#DCE5F0] bg-white p-5 sm:p-6">
            <div class="mb-4">
                <h2 class="font-display text-2xl font-bold text-[#10233F]">Riwayat transaksi terbaru</h2>
                <p class="text-xs text-slate-500">Setiap perubahan status reservasi tercatat di sini.</p>
            </div>

            <div class="space-y-3">
                @forelse ($riwayatTerbaru as $riwayat)
                    <div class="relative border-l-2 border-[#DCE5F0] pl-4">
                        <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-blue-500"></span>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-mono text-xs font-bold text-[#10233F]">{{ $riwayat->reservasi->kode_reservasi ?? '-' }}</span>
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
                    <div class="rounded-2xl border border-dashed border-[#CBD8E6] px-4 py-8 text-center">
                        <p class="text-sm text-slate-600">Belum ada perubahan status yang tercatat.</p>
                        <p class="mt-1 text-xs text-slate-500">Riwayat muncul setelah reservasi dibuat atau diubah.</p>
                    </div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
