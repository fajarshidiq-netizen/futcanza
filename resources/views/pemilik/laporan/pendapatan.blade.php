@extends('layouts.admin')

@section('title', 'Laporan Pendapatan - Futcanza')
@section('header', 'Laporan Pemilik')

@section('content')
@php
    $labelHarian = array_column($laporan['harian'], 'label');
    $nilaiHarian = array_map('floatval', array_column($laporan['harian'], 'total'));
    $labelBulanan = array_column($laporan['bulanan'], 'label');
    $nilaiBulanan = array_map('floatval', array_column($laporan['bulanan'], 'total'));
@endphp

<div class="space-y-6">
    @include('pemilik.laporan._navigasi')

    @include('pemilik.laporan._filter-periode', [
        'route' => 'pemilik.laporan.pendapatan',
        'laporan' => 'pendapatan',
        'filter' => $periode,
    ])

    <section class="relative overflow-hidden rounded-3xl bg-[#0B241E] px-6 py-7 text-white shadow-sm sm:px-8">
        <svg class="pointer-events-none absolute -right-10 -top-16 h-[320px] w-[320px] text-emerald-300/10" viewBox="0 0 320 320" fill="none" aria-hidden="true">
            <circle cx="160" cy="160" r="150" stroke="currentColor" stroke-width="3"/>
            <circle cx="160" cy="160" r="72" stroke="currentColor" stroke-width="3"/>
            <line x1="160" y1="10" x2="160" y2="310" stroke="currentColor" stroke-width="3"/>
        </svg>
        <div class="relative">
            <p class="text-sm font-medium text-emerald-200/80">
                Pendapatan disetujui, {{ \App\Support\Format::tanggal($periode['mulai']) }} s.d. {{ \App\Support\Format::tanggal($periode['selesai']) }}
            </p>
            <div class="mt-3 font-display text-5xl font-bold leading-none tabular-nums sm:text-6xl">{{ \App\Support\Format::rupiah($laporan['total']) }}</div>
            <div class="mt-4 flex flex-wrap gap-x-6 gap-y-2 text-sm text-emerald-50/75">
                <span>{{ \App\Support\Format::angka($laporan['jumlah_transaksi']) }} transaksi disetujui</span>
                <span>Rata-rata {{ \App\Support\Format::rupiah($laporan['rata_rata']) }} per transaksi</span>
                <span>Hari ini {{ \App\Support\Format::rupiah($hariIni['total']) }}</span>
                <span>Bulan ini {{ \App\Support\Format::rupiah($bulanIni['total']) }}</span>
            </div>
            <p class="mt-4 max-w-2xl text-xs leading-relaxed text-emerald-100/55">
                Pendapatan dihitung dari pembayaran berstatus disetujui, memakai waktu verifikasi atau waktu bayar bila belum tercatat.
            </p>
        </div>
    </section>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="rounded-2xl border border-[#DCE7E1] bg-white px-4 py-4">
            <div class="text-xs font-medium text-slate-500">Pembayaran QRIS</div>
            <div class="mt-1.5 font-display text-3xl font-bold leading-none text-[#0B241E] tabular-nums">{{ \App\Support\Format::rupiah($laporan['per_metode']['qris'] ?? 0) }}</div>
            <div class="mt-2 text-[11px] text-slate-500">Otomatis dari Midtrans</div>
        </div>
        <div class="rounded-2xl border border-[#DCE7E1] bg-white px-4 py-4">
            <div class="text-xs font-medium text-slate-500">Pembayaran tunai</div>
            <div class="mt-1.5 font-display text-3xl font-bold leading-none text-[#0B241E] tabular-nums">{{ \App\Support\Format::rupiah($laporan['per_metode']['tunai'] ?? 0) }}</div>
            <div class="mt-2 text-[11px] text-slate-500">Dicatat langsung oleh admin</div>
        </div>
        <div class="rounded-2xl border border-[#DCE7E1] bg-white px-4 py-4">
            <div class="text-xs font-medium text-slate-500">Pembayaran transfer</div>
            <div class="mt-1.5 font-display text-3xl font-bold leading-none text-[#0B241E] tabular-nums">{{ \App\Support\Format::rupiah($laporan['per_metode']['transfer'] ?? 0) }}</div>
            <div class="mt-2 text-[11px] text-slate-500">Data lama yang sudah disetujui</div>
        </div>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
        <section class="rounded-3xl border border-[#DCE7E1] bg-white p-5 sm:p-6">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Pendapatan harian</h2>
            <p class="mt-0.5 text-xs text-slate-500">Total pembayaran disetujui per tanggal dalam periode terpilih.</p>
            <div class="mt-4 h-72">
                <canvas id="grafikPendapatanHarian" role="img" aria-label="Grafik pendapatan harian pada periode terpilih"></canvas>
            </div>
        </section>

        <section class="rounded-3xl border border-[#DCE7E1] bg-white p-5 sm:p-6">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Pendapatan bulanan</h2>
            <p class="mt-0.5 text-xs text-slate-500">Rekap per bulan untuk melihat ritme pemasukan.</p>
            <div class="mt-4 h-72">
                <canvas id="grafikPendapatanBulanan" role="img" aria-label="Grafik pendapatan bulanan pada periode terpilih"></canvas>
            </div>
        </section>
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.35fr_0.65fr]">
        <section class="overflow-hidden rounded-3xl border border-[#DCE7E1] bg-white">
            <div class="border-b border-[#E3ECE7] px-5 py-4 sm:px-6">
                <h2 class="font-display text-2xl font-bold text-[#0B241E]">Rincian harian</h2>
                <p class="text-xs text-slate-500">Tanggal tanpa pembayaran disetujui tetap ditampilkan dengan nilai nol.</p>
            </div>
            <div class="max-h-[420px] overflow-auto">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 border-b border-[#E3ECE7] bg-[#F7FAF8] text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold sm:px-6">Tanggal</th>
                            <th class="px-5 py-3 text-right font-semibold sm:px-6">Transaksi</th>
                            <th class="px-5 py-3 text-right font-semibold sm:px-6">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E9F0EC]">
                        @foreach ($laporan['harian'] as $baris)
                            <tr class="hover:bg-[#F8FBF9]">
                                <td class="px-5 py-2.5 text-slate-700 sm:px-6">{{ $baris['label'] }}</td>
                                <td class="px-5 py-2.5 text-right tabular-nums text-slate-600 sm:px-6">{{ \App\Support\Format::angka($baris['jumlah_transaksi']) }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold tabular-nums text-[#0B241E] sm:px-6">{{ \App\Support\Format::rupiah($baris['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-3xl border border-[#DCE7E1] bg-white">
            <div class="border-b border-[#E3ECE7] px-5 py-4 sm:px-6">
                <h2 class="font-display text-2xl font-bold text-[#0B241E]">Rincian bulanan</h2>
                <p class="text-xs text-slate-500">Total per bulan kalender.</p>
            </div>
            <div class="max-h-[420px] overflow-auto">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 border-b border-[#E3ECE7] bg-[#F7FAF8] text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold sm:px-6">Bulan</th>
                            <th class="px-5 py-3 text-right font-semibold sm:px-6">Pendapatan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E9F0EC]">
                        @foreach ($laporan['bulanan'] as $baris)
                            <tr class="hover:bg-[#F8FBF9]">
                                <td class="px-5 py-2.5 text-slate-700 sm:px-6">{{ $baris['label'] }}</td>
                                <td class="px-5 py-2.5 text-right font-semibold tabular-nums text-[#0B241E] sm:px-6">{{ \App\Support\Format::rupiah($baris['total']) }}</td>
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

    const rupiah = (nilai) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(nilai);
    const grid = { color: '#E6EFEA' };
    const labelHarian = @json($labelHarian);
    const nilaiHarian = @json($nilaiHarian);
    const labelBulanan = @json($labelBulanan);
    const nilaiBulanan = @json($nilaiBulanan);

    const elemenHarian = document.getElementById('grafikPendapatanHarian');
    if (elemenHarian) {
        new Chart(elemenHarian, {
            type: 'bar',
            data: {
                labels: labelHarian,
                datasets: [{
                    label: 'Pendapatan',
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
                    tooltip: { callbacks: { label: (ctx) => ' ' + rupiah(ctx.parsed.y) } },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { maxTicksLimit: 12, maxRotation: 0 } },
                    y: { beginAtZero: true, grid, ticks: { callback: (nilai) => 'Rp ' + Number(nilai).toLocaleString('id-ID') } },
                },
            },
        });
    }

    const elemenBulanan = document.getElementById('grafikPendapatanBulanan');
    if (elemenBulanan) {
        new Chart(elemenBulanan, {
            type: 'bar',
            data: {
                labels: labelBulanan,
                datasets: [{
                    label: 'Pendapatan',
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
                    tooltip: { callbacks: { label: (ctx) => ' ' + rupiah(ctx.parsed.y) } },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, grid, ticks: { callback: (nilai) => 'Rp ' + Number(nilai).toLocaleString('id-ID') } },
                },
            },
        });
    }
});
</script>
@endpush
