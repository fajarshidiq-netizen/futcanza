@php
    $parameterEkspor = array_merge(['laporan' => 'perbandingan'], $periode);
@endphp

<div class="flex flex-col gap-4 rounded-2xl border border-[#DCE7E1] bg-white p-4 sm:p-5 xl:flex-row xl:items-end xl:justify-between">
    <form method="GET" action="{{ route($route) }}" class="flex flex-col gap-3">
        <div class="flex flex-wrap items-end gap-3">
            <div class="rounded-xl bg-[#F4F8F6] px-3 py-2.5">
                <div class="mb-1.5 text-[11px] font-semibold text-slate-500">Periode A (pembanding)</div>
                <div class="flex flex-wrap items-end gap-2.5">
                    <div>
                        <label for="a_mulai" class="block text-xs font-medium text-slate-600">Mulai</label>
                        <input id="a_mulai" name="a_mulai" type="date" value="{{ $periode['a_mulai'] }}" required
                               class="mt-1 rounded-lg border border-[#C9D8D1] bg-white px-2.5 py-1.5 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                    </div>
                    <div>
                        <label for="a_selesai" class="block text-xs font-medium text-slate-600">Selesai</label>
                        <input id="a_selesai" name="a_selesai" type="date" value="{{ $periode['a_selesai'] }}" required
                               class="mt-1 rounded-lg border border-[#C9D8D1] bg-white px-2.5 py-1.5 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-[#F4F8F6] px-3 py-2.5">
                <div class="mb-1.5 text-[11px] font-semibold text-slate-500">Periode B (periode berjalan)</div>
                <div class="flex flex-wrap items-end gap-2.5">
                    <div>
                        <label for="b_mulai" class="block text-xs font-medium text-slate-600">Mulai</label>
                        <input id="b_mulai" name="b_mulai" type="date" value="{{ $periode['b_mulai'] }}" required
                               class="mt-1 rounded-lg border border-[#C9D8D1] bg-white px-2.5 py-1.5 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                    </div>
                    <div>
                        <label for="b_selesai" class="block text-xs font-medium text-slate-600">Selesai</label>
                        <input id="b_selesai" name="b_selesai" type="date" value="{{ $periode['b_selesai'] }}" required
                               class="mt-1 rounded-lg border border-[#C9D8D1] bg-white px-2.5 py-1.5 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-btn-primary type="submit" loadingText="Membandingkan...">Bandingkan periode</x-btn-primary>
            <a href="{{ route($route) }}" class="inline-flex items-center rounded-lg px-2 py-2.5 text-sm font-semibold text-slate-500 hover:text-emerald-800">Atur ulang</a>
        </div>
    </form>

    <div class="flex flex-col gap-2 xl:items-end">
        <span class="text-xs font-medium text-slate-500">Ekspor perbandingan ini</span>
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
