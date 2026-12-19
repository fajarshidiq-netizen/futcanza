@php
    $parameterEkspor = array_merge(['laporan' => $laporan], $filter);
@endphp

<div class="flex flex-col gap-4 rounded-2xl border border-[#DCE7E1] bg-white p-4 sm:p-5 xl:flex-row xl:items-end xl:justify-between">
    <form method="GET" action="{{ route($route) }}" class="flex flex-wrap items-end gap-3">
        <div>
            <label for="mulai" class="block text-xs font-medium text-slate-600">Tanggal mulai</label>
            <input id="mulai" name="mulai" type="date" value="{{ $periode['mulai'] }}" required
                   class="mt-1 rounded-lg border border-[#C9D8D1] bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
        </div>
        <div>
            <label for="selesai" class="block text-xs font-medium text-slate-600">Tanggal selesai</label>
            <input id="selesai" name="selesai" type="date" value="{{ $periode['selesai'] }}" required
                   class="mt-1 rounded-lg border border-[#C9D8D1] bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
        </div>
        <x-btn-primary type="submit" loadingText="Menyusun laporan...">Terapkan periode</x-btn-primary>
        <a href="{{ route($route) }}" class="inline-flex items-center rounded-lg px-2 py-2.5 text-sm font-semibold text-slate-500 hover:text-emerald-800">Atur ulang</a>
    </form>

    <div class="flex flex-col gap-2 xl:items-end">
        <span class="text-xs font-medium text-slate-500">Ekspor laporan periode ini</span>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('pemilik.ekspor', array_merge(['format' => 'csv'], $parameterEkspor)) }}"
               class="inline-flex items-center rounded-lg border border-[#CBDAD3] bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-emerald-400 hover:text-emerald-800">
                Unduh CSV
            </a>
            <a href="{{ route('pemilik.ekspor', array_merge(['format' => 'xlsx'], $parameterEkspor)) }}"
               class="inline-flex items-center rounded-lg border border-[#CBDAD3] bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-emerald-400 hover:text-emerald-800">
                Unduh Excel
            </a>
            <a href="{{ route('pemilik.ekspor', array_merge(['format' => 'pdf'], $parameterEkspor)) }}"
               class="inline-flex items-center rounded-lg border border-[#CBDAD3] bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-emerald-400 hover:text-emerald-800">
                Unduh PDF
            </a>
        </div>
    </div>
</div>
