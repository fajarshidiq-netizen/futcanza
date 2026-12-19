@extends('layouts.admin')

@section('title', 'Laporan Reservasi - Futcanza')
@section('header', 'Laporan Pemilik')

@section('content')
@php
    $labelHarian = array_column($laporan['per_hari'], 'label');
    $nilaiHarian = array_map('intval', array_column($laporan['per_hari'], 'jumlah'));
    $labelBulanan = array_column($laporan['per_bulan'], 'label');
    $nilaiBulanan = array_map('intval', array_column($laporan['per_bulan'], 'jumlah'));
@endphp

<div class="space-y-6">
    @include('pemilik.laporan._navigasi')

    @include('pemilik.laporan._filter-periode', [
        'route' => 'pemilik.laporan.reservasi',
        'laporan' => 'reservasi',
        'filter' => $periode,
    ])

    <section class="relative overflow-hidden rounded-3xl bg-[#0B241E] px-6 py-7 text-white shadow-sm sm:px-8">
        <svg class="pointer-events-none absolute -bottom-24 -right-12 h-[380px] w-[380px] text-emerald-300/10" viewBox="0 0 380 380" fill="none" aria-hidden="true">
            <rect x="1" y="1" width="378" height="378" rx="26" stroke="currentColor" stroke-width="3"/>
            <line x1="190" y1="1" x2="190" y2="379" stroke="currentColor" stroke-width="3"/>
            <rect x="1" y="95" width="62" height="190" stroke="currentColor" stroke-width="3"/>
            <rect x="317" y="95" width="62" height="190" stroke="currentColor" stroke-width="3"/>
            <circle cx="190" cy="190" r="58" stroke="currentColor" stroke-width="3"/>
        </svg>

        <div class="relative flex flex-col gap-7">
            <div class="max-w-2xl">
                <p class="text-sm font-medium text-emerald-200/80">
                    Reservasi tercatat, {{ \App\Support\Format::tanggal($periode['mulai']) }} s.d. {{ \App\Support\Format::tanggal($periode['selesai']) }}
                </p>
                <div class="mt-3 flex flex-wrap items-baseline gap-x-4 gap-y-1">
                    <span class="font-display text-6xl font-bold leading-none tabular-nums sm:text-7xl">{{ \App\Support\Format::angka($laporan['total']) }}</span>
                    <span class="text-sm text-emerald-50/75">reservasi pada periode ini</span>
                </div>
                <p class="mt-4 max-w-xl text-xs leading-relaxed text-emerald-100/55">
                    Seluruh status reservasi dihitung, termasuk yang dibatalkan. Hanya reservasi berstatus dikonfirmasi dan selesai yang masuk sebagai jam terpakai pada laporan okupansi.
                </p>
            </div>

            <dl class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-emerald-100/65">Dikonfirmasi &amp; selesai</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none text-emerald-300 tabular-nums">{{ \App\Support\Format::angka($laporan['terpakai']) }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-emerald-100/65">Menunggu pembayaran / verifikasi</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none text-amber-300 tabular-nums">{{ \App\Support\Format::angka($laporan['menunggu']) }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-emerald-100/65">Dibatalkan</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none tabular-nums">{{ \App\Support\Format::angka($laporan['dibatalkan']) }}</dd>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/5 px-4 py-4">
                    <dt class="text-xs font-medium text-emerald-100/65">Tidak hadir</dt>
                    <dd class="mt-2 font-display text-4xl font-bold leading-none tabular-nums">{{ \App\Support\Format::angka($laporan['tidak_hadir']) }}</dd>
                </div>
            </dl>
        </div>
    </section>

    <section>
        <div class="mb-3">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Reservasi per status</h2>
            <p class="text-xs text-slate-500">Jumlah reservasi pada rentang tanggal terpilih untuk setiap status.</p>
        </div>

        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
            @foreach ($laporan['per_status'] as $status)
                <div class="rounded-2xl border border-[#DCE7E1] bg-white p-4">
                    <div class="text-xs font-medium leading-snug text-slate-500">{{ $status['label'] }}</div>
                    <div class="mt-2 font-display text-4xl font-bold leading-none text-[#0B241E] tabular-nums">{{ \App\Support\Format::angka($status['jumlah']) }}</div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
        <section class="rounded-3xl border border-[#DCE7E1] bg-white p-5 sm:p-6">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Reservasi harian</h2>
            <p class="mt-0.5 text-xs text-slate-500">Jumlah reservasi per tanggal dalam periode terpilih.</p>
            <div class="mt-4 h-72">
                <canvas id="grafikReservasiHarian" role="img" aria-label="Grafik jumlah reservasi harian pada periode terpilih"></canvas>
            </div>
        </section>

        <section class="rounded-3xl border border-[#DCE7E1] bg-white p-5 sm:p-6">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Reservasi bulanan</h2>
            <p class="mt-0.5 text-xs text-slate-500">Rekap jumlah reservasi per bulan kalender.</p>
            <div class="mt-4 h-72">
                <canvas id="grafikReservasiBulanan" role="img" aria-label="Grafik jumlah reservasi bulanan pada periode terpilih"></canvas>
            </div>
        </section>
    </div>

    <div class="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
        <section class="overflow-hidden rounded-3xl border border-[#DCE7E1] bg-white">
            <div class="border-b border-[#E3ECE7] px-5 py-4 sm:px-6">
                <h2 class="font-display text-2xl font-bold text-[#0B241E]">Reservasi per lapangan</h2>
                <p class="text-xs text-slate-500">Porsi reservasi yang dikonfirmasi atau selesai di tiap lapangan.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-[#E3ECE7] bg-[#F7FAF8] text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold sm:px-6">Lapangan</th>
                            <th class="px-5 py-3 text-right font-semibold sm:px-6">Total</th>
                            <th class="px-5 py-3 text-right font-semibold sm:px-6">Terpakai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E9F0EC]">
                        @forelse ($laporan['per_lapangan'] as $baris)
                            <tr class="hover:bg-[#F8FBF9]">
                                <td class="px-5 py-2.5 sm:px-6">
                                    <div class="font-medium text-slate-700">{{ $baris['nama_lapangan'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $baris['status_lapangan'] === 'aktif' ? 'Aktif' : 'Nonaktif' }}</div>
                                </td>
                                <td class="px-5 py-2.5 text-right tabular-nums text-slate-600 sm:px-6">{{ \App\Support\Format::angka($baris['jumlah']) }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold tabular-nums text-[#0B241E] sm:px-6">{{ \App\Support\Format::angka($baris['terpakai']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-sm text-slate-500 sm:px-6">Belum ada lapangan yang terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-3xl border border-[#DCE7E1] bg-white">
            <div class="border-b border-[#E3ECE7] px-5 py-4 sm:px-6">
                <h2 class="font-display text-2xl font-bold text-[#0B241E]">Rincian harian</h2>
                <p class="text-xs text-slate-500">Tanggal tanpa reservasi tetap ditampilkan dengan nilai nol.</p>
            </div>
            <div class="max-h-[420px] overflow-auto">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 border-b border-[#E3ECE7] bg-[#F7FAF8] text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold sm:px-6">Tanggal</th>
                            <th class="px-5 py-3 text-right font-semibold sm:px-6">Jumlah reservasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E9F0EC]">
                        @foreach ($laporan['per_hari'] as $baris)
                            <tr class="hover:bg-[#F8FBF9]">
                                <td class="px-5 py-2.5 text-slate-700 sm:px-6">{{ $baris['label'] }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold tabular-nums text-[#0B241E] sm:px-6">{{ \App\Support\Format::angka($baris['jumlah']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;

    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = '#5B6E66';

    const grid = { color: '#E6EFEA' };
    const labelHarian = @json($labelHarian);
    const nilaiHarian = @json($nilaiHarian);
    const labelBulanan = @json($labelBulanan);
    const nilaiBulanan = @json($nilaiBulanan);
    const opsiJumlah = (ctx) => ' ' + Number(ctx.parsed.y).toLocaleString('id-ID') + ' reservasi';

    const elemenHarian = document.getElementById('grafikReservasiHarian');
    if (elemenHarian) {
        new Chart(elemenHarian, {
            type: 'bar',
            data: {
                labels: labelHarian,
                datasets: [{
                    label: 'Reservasi',
                    data: nilaiHarian,
                    backgroundColor: '#0E7A5F',
                    hoverBackgroundColor: '#0B614C',
                    borderRadius: 6,
                    maxBarThickness: 34,
                }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: opsiJumlah } },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { maxTicksLimit: 12, maxRotation: 0 } },
                    y: { beginAtZero: true, grid, ticks: { precision: 0 } },
                },
            },
        });
    }

    const elemenBulanan = document.getElementById('grafikReservasiBulanan');
    if (elemenBulanan) {
        new Chart(elemenBulanan, {
            type: 'bar',
            data: {
                labels: labelBulanan,
                datasets: [{
                    label: 'Reservasi',
                    data: nilaiBulanan,
                    backgroundColor: '#7BBFA5',
                    hoverBackgroundColor: '#0E7A5F',
                    borderRadius: 6,
                    maxBarThickness: 44,
                }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: opsiJumlah } },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid, ticks: { precision: 0 } },
                },
            },
        });
    }
});
</script>
@endpush
