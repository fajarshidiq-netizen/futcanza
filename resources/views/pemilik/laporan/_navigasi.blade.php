@php
    $tabLaporan = [
        ['route' => 'pemilik.laporan.pendapatan', 'label' => 'Pendapatan', 'aktif' => request()->routeIs('pemilik.laporan.pendapatan')],
        ['route' => 'pemilik.laporan.reservasi', 'label' => 'Reservasi', 'aktif' => request()->routeIs('pemilik.laporan.reservasi')],
        ['route' => 'pemilik.okupansi.index', 'label' => 'Okupansi & Jam Ramai', 'aktif' => request()->routeIs('pemilik.okupansi.*')],
        ['route' => 'pemilik.perbandingan', 'label' => 'Perbandingan Periode', 'aktif' => request()->routeIs('pemilik.perbandingan')],
    ];
@endphp

<nav class="flex gap-1 overflow-x-auto border-b border-[#D6E0EC]" aria-label="Laporan pemilik">
    @foreach ($tabLaporan as $tab)
        <a href="{{ route($tab['route']) }}"
           class="shrink-0 border-b-2 px-4 py-2.5 text-sm font-semibold transition {{ $tab['aktif'] ? 'border-blue-600 text-[#10233F]' : 'border-transparent text-slate-500 hover:border-[#B7C7DB] hover:text-[#10233F]' }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
