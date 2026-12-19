@extends('layouts.admin')

@section('title', 'Perbandingan Periode - Futcanza')
@section('header', 'Laporan Pemilik')

@section('content')
@php
    $periodeA = $laporan['periode_a'];
    $periodeB = $laporan['periode_b'];
    $metrikPendapatan = collect($laporan['perbandingan'])->firstWhere('kunci', 'pendapatan');

    $formatNilai = function (float $nilai, string $format): string {
        return match ($format) {
            'rupiah' => \App\Support\Format::rupiah($nilai),
            'persen' => \App\Support\Format::persen($nilai),
            'jam' => \App\Support\Format::angka($nilai, 1) . ' jam',
            default => \App\Support\Format::angka($nilai),
        };
    };

    $formatPerubahan = fn (?float $nilai): string => $nilai === null ? '-' : \App\Support\Format::perubahanPersen($nilai);

    $kelasPerubahan = function (?float $nilai): string {
        if ($nilai === null || abs($nilai) < 0.05) {
            return 'text-slate-500';
        }

        return $nilai > 0 ? 'text-emerald-700' : 'text-rose-700';
    };

    $labelLapangan = array_column($laporan['per_lapangan'], 'nama_lapangan');
    $pendapatanA = array_map(fn ($baris) => (float) $baris['pendapatan_a'], $laporan['per_lapangan']);
    $pendapatanB = array_map(fn ($baris) => (float) $baris['pendapatan_b'], $laporan['per_lapangan']);
    $okupansiA = array_map(fn ($baris) => (float) $baris['okupansi_a'], $laporan['per_lapangan']);
    $okupansiB = array_map(fn ($baris) => (float) $baris['okupansi_b'], $laporan['per_lapangan']);
@endphp

<div class="space-y-6">
    @include('pemilik.laporan._navigasi')

    @include('pemilik.laporan._filter-perbandingan', [
        'route' => 'pemilik.perbandingan',
        'periode' => $periode,
    ])

    <section class="relative overflow-hidden rounded-3xl bg-[#0B241E] px-6 py-7 text-white shadow-sm sm:px-8">
        <svg class="pointer-events-none absolute -right-14 -top-20 h-[360px] w-[360px] text-emerald-300/10" viewBox="0 0 360 360" fill="none" aria-hidden="true">
            <rect x="1" y="1" width="358" height="358" rx="26" stroke="currentColor" stroke-width="3"/>
            <line x1="180" y1="1" x2="180" y2="359" stroke="currentColor" stroke-width="3"/>
            <circle cx="180" cy="180" r="64" stroke="currentColor" stroke-width="3"/>
            <rect x="1" y="95" width="58" height="170" stroke="currentColor" stroke-width="3"/>
            <rect x="301" y="95" width="58" height="170" stroke="currentColor" stroke-width="3"/>
        </svg>

        <div class="relative grid gap-7 lg:grid-cols-[1.2fr_0.8fr] lg:items-stretch">
            <div class="max-w-2xl">
                <p class="text-sm font-medium text-emerald-200/80">
                    Pendapatan periode B, {{ \App\Support\Format::tanggal($periodeB['mulai']) }} s.d. {{ \App\Support\Format::tanggal($periodeB['selesai']) }}
                </p>
                <div class="mt-3 font-display text-5xl font-bold leading-none tabular-nums sm:text-6xl">{{ \App\Support\Format::rupiah($periodeB['pendapatan']) }}</div>
                <div class="mt-4 flex flex-wrap items-center gap-2.5 text-sm">
                    <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-semibold {{ ($metrikPendapatan['perubahan_persen'] ?? null) !== null && $metrikPendapatan['perubahan_persen'] < 0 ? 'text-rose-200' : 'text-emerald-200' }}">
                        {{ $formatPerubahan($metrikPendapatan['perubahan_persen'] ?? null) }} dibanding periode A
                    </span>
                    <span class="text-emerald-50/75">Periode A: {{ \App\Support\Format::rupiah($periodeA['pendapatan']) }}</span>
                </div>
                <p class="mt-4 max-w-xl text-xs leading-relaxed text-emerald-100/55">
                    Periode A berjalan {{ \App\Support\Format::tanggal($periodeA['mulai']) }} s.d. {{ \App\Support\Format::tanggal($periodeA['selesai']) }}.
                    Perbandingan memakai definisi yang sama dengan laporan pendapatan dan okupansi, yaitu pembayaran disetujui serta reservasi dikonfirmasi atau selesai.
                </p>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="flex flex-col justify-between rounded-2xl border border-white/10 bg-white/5 p-4">
                    <div class="text-xs font-medium text-emerald-100/60">Okupansi periode B</div>
                    <div class="mt-2 font-display text-4xl font-bold leading-none text-emerald-300 tabular-nums">{{ \App\Support\Format::persen($periodeB['okupansi_persen']) }}</div>
                    <div class="mt-2 text-xs text-emerald-100/60">Periode A: {{ \App\Support\Format::persen($periodeA['okupansi_persen']) }}</div>
                </div>
                <div class="flex flex-col justify-between rounded-2xl border border-white/10 bg-white/5 p-4">
                    <div class="text-xs font-medium text-emerald-100/60">Reservasi terpakai periode B</div>
                    <div class="mt-2 font-display text-4xl font-bold leading-none tabular-nums">{{ \App\Support\Format::angka($periodeB['reservasi_terpakai']) }}</div>
                    <div class="mt-2 text-xs text-emerald-100/60">Periode A: {{ \App\Support\Format::angka($periodeA['reservasi_terpakai']) }}</div>
                </div>
            </div>
        </div>
    </section>

    <section class="overflow-hidden rounded-3xl border border-[#DCE7E1] bg-white">
        <div class="border-b border-[#E3ECE7] px-5 py-4 sm:px-6">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Ringkasan perbandingan</h2>
            <p class="text-xs text-slate-500">Nilai periode A, periode B, dan besar perubahannya untuk setiap indikator.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#E3ECE7] bg-[#F7FAF8] text-xs text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold sm:px-6">Indikator</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Periode A</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Periode B</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Perubahan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E9F0EC]">
                    @foreach ($laporan['perbandingan'] as $baris)
                        <tr class="hover:bg-[#F8FBF9]">
                            <td class="px-5 py-3 font-medium text-slate-700 sm:px-6">{{ $baris['label'] }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-slate-600 sm:px-6">{{ $formatNilai((float) $baris['nilai_a'], $baris['format']) }}</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums text-[#0B241E] sm:px-6">{{ $formatNilai((float) $baris['nilai_b'], $baris['format']) }}</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums sm:px-6 {{ $kelasPerubahan($baris['perubahan_persen']) }}">{{ $formatPerubahan($baris['perubahan_persen']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="border-t border-[#E9F0EC] px-5 py-3 text-[11px] leading-relaxed text-slate-500 sm:px-6">
            Perubahan dihitung dari selisih periode B terhadap periode A. Tanda minus berarti periode B lebih rendah. Perubahan tidak dapat dihitung bila nilai periode A nol.
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-2">
        <section class="rounded-3xl border border-[#DCE7E1] bg-white p-5 sm:p-6">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Pendapatan per lapangan</h2>
            <p class="mt-0.5 text-xs text-slate-500">Perbandingan pendapatan disetujui antara periode A dan periode B.</p>
            <div class="mt-4 h-72">
                <canvas id="grafikPendapatanLapangan" role="img" aria-label="Grafik perbandingan pendapatan per lapangan antara periode A dan periode B"></canvas>
            </div>
        </section>

        <section class="rounded-3xl border border-[#DCE7E1] bg-white p-5 sm:p-6">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Okupansi per lapangan</h2>
            <p class="mt-0.5 text-xs text-slate-500">Tingkat pemakaian jam tiap lapangan pada kedua periode.</p>
            <div class="mt-4 h-72">
                <canvas id="grafikOkupansiLapangan" role="img" aria-label="Grafik perbandingan okupansi per lapangan antara periode A dan periode B"></canvas>
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-3xl border border-[#DCE7E1] bg-white">
        <div class="border-b border-[#E3ECE7] px-5 py-4 sm:px-6">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Perbandingan per lapangan</h2>
            <p class="text-xs text-slate-500">Pendapatan dan okupansi masing-masing lapangan pada periode A dan periode B.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#E3ECE7] bg-[#F7FAF8] text-xs text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold sm:px-6">Lapangan</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Pendapatan A</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Pendapatan B</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Perubahan</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Okupansi A</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Okupansi B</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E9F0EC]">
                    @forelse ($laporan['per_lapangan'] as $baris)
                        <tr class="hover:bg-[#F8FBF9]">
                            <td class="px-5 py-3 font-medium text-slate-700 sm:px-6">{{ $baris['nama_lapangan'] }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-slate-600 sm:px-6">{{ \App\Support\Format::rupiah($baris['pendapatan_a']) }}</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums text-[#0B241E] sm:px-6">{{ \App\Support\Format::rupiah($baris['pendapatan_b']) }}</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums sm:px-6 {{ $kelasPerubahan($baris['perubahan_pendapatan_persen']) }}">{{ $formatPerubahan($baris['perubahan_pendapatan_persen']) }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-slate-600 sm:px-6">{{ \App\Support\Format::persen($baris['okupansi_a']) }}</td>
                            <td class="px-5 py-3 text-right font-semibold tabular-nums text-[#0B241E] sm:px-6">{{ \App\Support\Format::persen($baris['okupansi_b']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500 sm:px-6">Belum ada lapangan yang terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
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
    const labelLapangan = @json($labelLapangan);
    const pendapatanA = @json($pendapatanA);
    const pendapatanB = @json($pendapatanB);
    const okupansiA = @json($okupansiA);
    const okupansiB = @json($okupansiB);

    const rupiah = (nilai) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(nilai);
    const persen = (nilai) => Number(nilai).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%';

    const elemenPendapatan = document.getElementById('grafikPendapatanLapangan');
    if (elemenPendapatan) {
        new Chart(elemenPendapatan, {
            type: 'bar',
            data: {
                labels: labelLapangan,
                datasets: [
                    {
                        label: 'Periode A',
                        data: pendapatanA,
                        backgroundColor: '#9CC9B8',
                        hoverBackgroundColor: '#7BBFA5',
                        borderRadius: 6,
                        maxBarThickness: 36,
                    },
                    {
                        label: 'Periode B',
                        data: pendapatanB,
                        backgroundColor: '#0E7A5F',
                        hoverBackgroundColor: '#0B614C',
                        borderRadius: 6,
                        maxBarThickness: 36,
                    },
                ],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'circle' } },
                    tooltip: { callbacks: { label: (ctx) => ' ' + ctx.dataset.label + ': ' + rupiah(ctx.parsed.y) } },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid, ticks: { callback: (nilai) => 'Rp ' + Number(nilai).toLocaleString('id-ID') } },
                },
            },
        });
    }

    const elemenOkupansi = document.getElementById('grafikOkupansiLapangan');
    if (elemenOkupansi) {
        new Chart(elemenOkupansi, {
            type: 'bar',
            data: {
                labels: labelLapangan,
                datasets: [
                    {
                        label: 'Periode A',
                        data: okupansiA,
                        backgroundColor: '#9CC9B8',
                        hoverBackgroundColor: '#7BBFA5',
                        borderRadius: 6,
                        maxBarThickness: 36,
                    },
                    {
                        label: 'Periode B',
                        data: okupansiB,
                        backgroundColor: '#0E7A5F',
                        hoverBackgroundColor: '#0B614C',
                        borderRadius: 6,
                        maxBarThickness: 36,
                    },
                ],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 10, boxHeight: 10, usePointStyle: true, pointStyle: 'circle' } },
                    tooltip: { callbacks: { label: (ctx) => ' ' + ctx.dataset.label + ': ' + persen(ctx.parsed.y) } },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, max: 100, grid, ticks: { callback: (nilai) => nilai + '%' } },
                },
            },
        });
    }
});
</script>
@endpush
