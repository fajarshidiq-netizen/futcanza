@php
    $tabLaporan = [
        ['route' => 'pemilik.laporan.pendapatan', 'label' => 'Pendapatan', 'aktif' => request()->routeIs('pemilik.laporan.pendapatan')],
        ['route' => 'pemilik.laporan.reservasi', 'label' => 'Reservasi', 'aktif' => request()->routeIs('pemilik.laporan.reservasi')],
        ['route' => 'pemilik.okupansi.index', 'label' => 'Okupansi & Jam Ramai', 'aktif' => request()->routeIs('pemilik.okupansi.*')],
        ['route' => 'pemilik.perbandingan', 'label' => 'Perbandingan Periode', 'aktif' => request()->routeIs('pemilik.perbandingan')],
    ];
@endphp

<nav class="flex gap-1 overflow-x-auto border-b border-[#D3E0D9]" aria-label="Laporan pemilik">
    @foreach ($tabLaporan as $tab)
        <a href="{{ route($tab['route']) }}"
           class="shrink-0 border-b-2 px-4 py-2.5 text-sm font-semibold transition {{ $tab['aktif'] ? 'border-emerald-600 text-[#0B241E]' : 'border-transparent text-slate-500 hover:border-[#B9D2C5] hover:text-[#0B241E]' }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
