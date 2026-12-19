@extends('layouts.admin')

@section('title', 'Okupansi & Jam Ramai - Futcanza')
@section('header', 'Laporan Pemilik')

@section('content')
@php
    $labelLapangan = array_column($laporan['per_lapangan'], 'nama_lapangan');
    $nilaiLapangan = array_map(fn ($baris) => (float) $baris['okupansi_persen'], $laporan['per_lapangan']);
    $labelJam = array_column($laporan['trafik_jam'], 'jam');
    $nilaiJam = array_map('intval', array_column($laporan['trafik_jam'], 'jumlah'));
    $maksJam = $nilaiJam === [] ? 0 : max($nilaiJam);
    $labelTren = array_column($laporan['tren_harian'], 'label');
    $nilaiTren = array_map(fn ($baris) => (float) $baris['okupansi_persen'], $laporan['tren_harian']);
    $jamRamai = $laporan['jam_paling_ramai'];
    $jamSepi = $laporan['jam_paling_sepi'];
@endphp

<div class="space-y-6">
    @include('pemilik.laporan._navigasi')

    @include('pemilik.laporan._filter-periode', [
        'route' => 'pemilik.okupansi.index',
        'laporan' => 'okupansi',
        'filter' => $periode,
    ])

    <section class="relative overflow-hidden rounded-3xl bg-[#0B241E] px-6 py-7 text-white shadow-sm sm:px-8">
        <svg class="pointer-events-none absolute -right-20 top-1/2 h-[420px] w-[420px] -translate-y-1/2 text-emerald-300/10" viewBox="0 0 420 420" fill="none" aria-hidden="true">
            <circle cx="210" cy="210" r="200" stroke="currentColor" stroke-width="3"/>
            <circle cx="210" cy="210" r="96" stroke="currentColor" stroke-width="3"/>
            <line x1="210" y1="10" x2="210" y2="410" stroke="currentColor" stroke-width="3"/>
            <circle cx="210" cy="210" r="5" fill="currentColor"/>
        </svg>

        <div class="relative grid gap-7 lg:grid-cols-[1.15fr_0.85fr_0.85fr] lg:items-stretch">
            <div class="max-w-xl">
                <p class="text-sm font-medium text-emerald-200/80">
                    Tingkat okupansi, {{ \App\Support\Format::tanggal($periode['mulai']) }} s.d. {{ \App\Support\Format::tanggal($periode['selesai']) }}
                </p>
                <div class="mt-3 font-display text-6xl font-bold leading-none text-emerald-300 tabular-nums sm:text-7xl">{{ \App\Support\Format::persen($laporan['okupansi_persen']) }}</div>
                <p class="mt-4 text-sm text-emerald-50/80">
                    {{ \App\Support\Format::angka($laporan['jam_terpakai'], 1) }} jam terpakai dari {{ \App\Support\Format::angka($laporan['jam_tersedia'], 1) }} jam tersedia
                </p>
                <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-xs text-emerald-100/60">
                    <span>{{ \App\Support\Format::angka($laporan['total_sesi']) }} sesi tercatat</span>
                    <span>{{ \App\Support\Format::angka($laporan['jumlah_hari']) }} hari dalam periode</span>
                </div>
                <p class="mt-4 max-w-md text-xs leading-relaxed text-emerald-100/50">
                    Okupansi dihitung dari jam reservasi berstatus dikonfirmasi atau selesai, dibagi total jam operasional lapangan pada rentang tanggal ini.
                </p>
            </div>

            <div class="flex flex-col justify-between rounded-2xl border border-white/10 bg-white/5 p-5">
                <div class="text-xs font-medium text-emerald-100/60">Jam paling ramai</div>
                @if ($jamRamai)
                    <div class="mt-2 font-display text-6xl font-bold leading-none tabular-nums">{{ \App\Support\Format::jam($jamRamai['jam']) }}</div>
                    <div class="mt-3 text-sm font-semibold text-emerald-300">{{ \App\Support\Format::angka($jamRamai['jumlah']) }} sesi</div>
                @else
                    <div class="mt-2 font-display text-4xl font-bold leading-none text-emerald-50/70">Belum ada</div>
                    <div class="mt-3 text-xs leading-relaxed text-emerald-100/55">Data jam ramai muncul setelah ada sesi terpakai di periode ini.</div>
                @endif
            </div>

            <div class="flex flex-col justify-between rounded-2xl border border-white/10 bg-white/5 p-5">
                <div class="text-xs font-medium text-emerald-100/60">Jam paling sepi</div>
                @if ($jamSepi)
                    <div class="mt-2 font-display text-6xl font-bold leading-none tabular-nums">{{ \App\Support\Format::jam($jamSepi['jam']) }}</div>
                    <div class="mt-3 text-sm font-semibold text-emerald-100/75">{{ \App\Support\Format::angka($jamSepi['jumlah']) }} sesi</div>
                @else
                    <div class="mt-2 font-display text-4xl font-bold leading-none text-emerald-50/70">Belum ada</div>
                    <div class="mt-3 text-xs leading-relaxed text-emerald-100/55">Data jam sepi muncul setelah ada reservasi terpakai di periode ini.</div>
                @endif
            </div>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <section class="rounded-3xl border border-[#DCE7E1] bg-white p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="font-display text-2xl font-bold text-[#0B241E]">Trafik per jam</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Jumlah sesi yang dimulai pada setiap jam operasional. Batang paling gelap menandai jam paling ramai.</p>
                </div>
            </div>

            @if ($laporan['total_sesi'] === 0)
                <div class="mt-4 rounded-2xl border border-dashed border-[#CBDAD3] px-4 py-3 text-xs text-slate-600">
                    Belum ada sesi terpakai pada periode ini, jadi semua jam masih nol. Pilih rentang tanggal lain atau periksa reservasi yang sudah dikonfirmasi.
                </div>
            @endif

            <div class="mt-4 h-80">
                <canvas id="grafikTrafikJam" role="img" aria-label="Grafik jumlah sesi per jam pada periode terpilih"></canvas>
            </div>
        </section>

        <section class="rounded-3xl border border-[#DCE7E1] bg-white p-5 sm:p-6">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Okupansi per lapangan</h2>
            <p class="mt-0.5 text-xs text-slate-500">Persentase jam terpakai dibanding jam tersedia tiap lapangan.</p>
            <div class="mt-4 h-80">
                <canvas id="grafikOkupansiLapangan" role="img" aria-label="Grafik tingkat okupansi per lapangan"></canvas>
            </div>
        </section>
    </div>

    <section class="overflow-hidden rounded-3xl border border-[#DCE7E1] bg-white">
        <div class="border-b border-[#E3ECE7] px-5 py-4 sm:px-6">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Rincian okupansi per lapangan</h2>
            <p class="text-xs text-slate-500">Jam tersedia mengikuti jam operasional masing-masing lapangan untuk setiap hari dalam periode.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#E3ECE7] bg-[#F7FAF8] text-xs text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold sm:px-6">Lapangan</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Reservasi terpakai</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Jam terpakai</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Jam tersedia</th>
                        <th class="px-5 py-3 text-right font-semibold sm:px-6">Okupansi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E9F0EC]">
                    @forelse ($laporan['per_lapangan'] as $baris)
                        <tr class="hover:bg-[#F8FBF9]">
                            <td class="px-5 py-3 sm:px-6">
                                <div class="font-medium text-slate-700">{{ $baris['nama_lapangan'] }}</div>
                                <div class="text-[11px] text-slate-500">{{ $baris['status_lapangan'] === 'aktif' ? 'Aktif' : 'Nonaktif' }}</div>
                            </td>
                            <td class="px-5 py-3 text-right tabular-nums text-slate-600 sm:px-6">{{ \App\Support\Format::angka($baris['jumlah_reservasi']) }}</td>
                            <td class="px-5 py-3 text-right tabular-nums text-slate-600 sm:px-6">{{ \App\Support\Format::angka($baris['jam_terpakai'], 1) }} jam</td>
                            <td class="px-5 py-3 text-right tabular-nums text-slate-600 sm:px-6">{{ \App\Support\Format::angka($baris['jam_tersedia'], 1) }} jam</td>
                            <td class="px-5 py-3 sm:px-6">
                                <div class="flex items-center justify-end gap-3">
                                    <div class="h-1.5 w-24 overflow-hidden rounded-full bg-[#E3ECE7]">
                                        <div class="h-full rounded-full bg-emerald-600" style="width: {{ min(100, (float) $baris['okupansi_persen']) }}%"></div>
                                    </div>
                                    <span class="w-14 text-right font-semibold tabular-nums text-[#0B241E]">{{ \App\Support\Format::persen($baris['okupansi_persen']) }}</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500 sm:px-6">Belum ada lapangan yang terdaftar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="grid gap-6 xl:grid-cols-[1.2fr_0.8fr]">
        <section class="rounded-3xl border border-[#DCE7E1] bg-white p-5 sm:p-6">
            <h2 class="font-display text-2xl font-bold text-[#0B241E]">Tren okupansi harian</h2>
            <p class="mt-0.5 text-xs text-slate-500">Persentase okupansi seluruh lapangan untuk setiap tanggal dalam periode.</p>
            <div class="mt-4 h-72">
                <canvas id="grafikTrenOkupansi" role="img" aria-label="Grafik tren okupansi harian pada periode terpilih"></canvas>
            </div>
        </section>

        <section class="overflow-hidden rounded-3xl border border-[#DCE7E1] bg-white">
            <div class="border-b border-[#E3ECE7] px-5 py-4 sm:px-6">
                <h2 class="font-display text-2xl font-bold text-[#0B241E]">Rincian harian</h2>
                <p class="text-xs text-slate-500">Tanggal tanpa sesi tetap ditampilkan dengan nilai nol.</p>
            </div>
            <div class="max-h-[420px] overflow-auto">
                <table class="w-full text-left text-sm">
                    <thead class="sticky top-0 border-b border-[#E3ECE7] bg-[#F7FAF8] text-xs text-slate-500">
                        <tr>
                            <th class="px-5 py-3 font-semibold sm:px-6">Tanggal</th>
                            <th class="px-5 py-3 text-right font-semibold sm:px-6">Terpakai</th>
                            <th class="px-5 py-3 text-right font-semibold sm:px-6">Okupansi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E9F0EC]">
                        @foreach ($laporan['tren_harian'] as $baris)
                            <tr class="hover:bg-[#F8FBF9]">
                                <td class="px-5 py-2.5 text-slate-700 sm:px-6">{{ $baris['label'] }}</td>
                                <td class="px-5 py-2.5 text-right tabular-nums text-slate-600 sm:px-6">{{ \App\Support\Format::angka($baris['jam_terpakai'], 1) }} / {{ \App\Support\Format::angka($baris['jam_tersedia'], 1) }} jam</td>
                                <td class="px-5 py-2.5 text-right font-semibold tabular-nums text-[#0B241E] sm:px-6">{{ \App\Support\Format::persen($baris['okupansi_persen']) }}</td>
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
    const labelJam = @json($labelJam);
    const nilaiJam = @json($nilaiJam);
    const maksJam = @json($maksJam);
    const labelLapangan = @json($labelLapangan);
    const nilaiLapangan = @json($nilaiLapangan);
    const labelTren = @json($labelTren);
    const nilaiTren = @json($nilaiTren);
    const persen = (nilai) => Number(nilai).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + '%';

    const elemenTrafik = document.getElementById('grafikTrafikJam');
    if (elemenTrafik) {
        new Chart(elemenTrafik, {
            type: 'bar',
            data: {
                labels: labelJam,
                datasets: [{
                    label: 'Sesi',
                    data: nilaiJam,
                    backgroundColor: nilaiJam.map((nilai) => (maksJam > 0 && nilai === maksJam) ? '#0E7A5F' : '#B9D9CC'),
                    hoverBackgroundColor: '#0B614C',
                    borderRadius: 6,
                    maxBarThickness: 30,
                }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => ' ' + Number(ctx.parsed.y).toLocaleString('id-ID') + ' sesi' } },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { maxRotation: 0 } },
                    y: { beginAtZero: true, grid, ticks: { precision: 0 } },
                },
            },
        });
    }

    const elemenLapangan = document.getElementById('grafikOkupansiLapangan');
    if (elemenLapangan) {
        new Chart(elemenLapangan, {
            type: 'bar',
            data: {
                labels: labelLapangan,
                datasets: [{
                    label: 'Okupansi',
                    data: nilaiLapangan,
                    backgroundColor: '#0E7A5F',
                    hoverBackgroundColor: '#0B614C',
                    borderRadius: 6,
                    maxBarThickness: 28,
                }],
            },
            options: {
                indexAxis: 'y',
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => ' ' + persen(ctx.parsed.x) } },
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        max: 100,
                        grid,
                        ticks: { callback: (nilai) => nilai + '%' },
                    },
                    y: { grid: { display: false } },
                },
            },
        });
    }

    const elemenTren = document.getElementById('grafikTrenOkupansi');
    if (elemenTren) {
        new Chart(elemenTren, {
            type: 'line',
            data: {
                labels: labelTren,
                datasets: [{
                    label: 'Okupansi',
                    data: nilaiTren,
                    borderColor: '#0E7A5F',
                    backgroundColor: 'rgba(14, 122, 95, 0.12)',
                    fill: true,
                    tension: 0.28,
                    pointRadius: 3,
                    pointHoverRadius: 5,
                    pointBackgroundColor: '#0E7A5F',
                    borderWidth: 2,
                }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => ' ' + persen(ctx.parsed.y) } },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { maxTicksLimit: 12, maxRotation: 0 } },
                    y: {
                        beginAtZero: true,
                        grid,
                        ticks: { callback: (nilai) => nilai + '%' },
                    },
                },
            },
        });
    }
});
</script>
@endpush
