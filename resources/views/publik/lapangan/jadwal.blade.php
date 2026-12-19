@extends('layouts.app')

@section('title', "Jadwal {$lapangan->nama_lapangan} | Futcanza")

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
    <div class="mb-5">
        <a href="{{ route('lapangan.index', ['tanggal' => $tanggal]) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-emerald-800 hover:underline">&larr; Kembali ke daftar lapangan</a>
    </div>

    <header class="relative overflow-hidden rounded-3xl bg-[#0B241E] px-5 py-6 text-white sm:px-7 sm:py-7">
        <svg class="pointer-events-none absolute -right-16 -top-16 h-[320px] w-[320px] text-emerald-300/10" viewBox="0 0 320 320" fill="none" aria-hidden="true">
            <rect x="1" y="1" width="318" height="318" rx="24" stroke="currentColor" stroke-width="3"/>
            <line x1="160" y1="1" x2="160" y2="319" stroke="currentColor" stroke-width="3"/>
            <circle cx="160" cy="160" r="56" stroke="currentColor" stroke-width="3"/>
            <circle cx="160" cy="160" r="5" fill="currentColor"/>
            <rect x="1" y="86" width="52" height="148" stroke="currentColor" stroke-width="3"/>
            <rect x="267" y="86" width="52" height="148" stroke="currentColor" stroke-width="3"/>
        </svg>

        <div class="relative flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-medium text-emerald-200/80">Jadwal lapangan</p>
                <h1 class="mt-1 font-display text-4xl font-bold leading-none sm:text-5xl">{{ $lapangan->nama_lapangan }}</h1>
                @if ($lapangan->deskripsi)
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-emerald-50/75">{{ $lapangan->deskripsi }}</p>
                @endif
                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-emerald-100/70">
                    <span>{{ \App\Support\Format::tanggalHari($tanggal) }}</span>
                    @if ($operasional)
                        <span>Buka {{ \App\Support\Format::jam($operasional->jam_buka) }}–{{ \App\Support\Format::jam($operasional->jam_tutup) }} WIB</span>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('lapangan.jadwal', $lapangan) }}" class="shrink-0">
                <label for="tanggal" class="block text-xs font-medium text-emerald-100/70">Ganti tanggal</label>
                <input
                    id="tanggal"
                    name="tanggal"
                    type="date"
                    min="{{ now()->toDateString() }}"
                    value="{{ $tanggal }}"
                    onchange="this.form.submit()"
                    class="mt-1.5 rounded-lg border border-white/20 bg-white px-3 py-2 text-sm text-slate-800 focus:border-emerald-300 focus:outline-none focus:ring-2 focus:ring-emerald-300/40"
                >
            </form>
        </div>
    </header>

    <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
        <span class="font-medium text-slate-500">Keterangan status:</span>
        <x-status-badge status="tersedia" />
        <x-status-badge status="dipilih" />
        <x-status-badge status="terisi" />
        <x-status-badge status="tutup" />
    </div>

    @if (! $operasional || count($slots) === 0)
        <div class="mt-4 rounded-2xl border border-dashed border-[#CBDAD3] bg-white p-10 text-center">
            <p class="font-display text-2xl font-bold text-[#0B241E]">Tidak ada jadwal pada tanggal ini</p>
            <p class="mt-1 text-sm text-slate-500">Lapangan tidak beroperasi atau belum memiliki jadwal untuk {{ \App\Support\Format::tanggalHari($tanggal) }}.</p>
            <a href="{{ route('lapangan.index', ['tanggal' => $tanggal]) }}" class="mt-3 inline-block text-sm font-semibold text-emerald-800 hover:underline">Pilih lapangan lain</a>
        </div>
    @else
        <div
            x-data="pemilihSlot(@js($slots))"
            class="mt-4 grid items-start gap-6 lg:grid-cols-12"
        >
            <section class="rounded-2xl border border-[#DCE7E1] bg-white p-5 sm:p-6 lg:col-span-8">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="font-display text-2xl font-bold text-[#0B241E]">Pilih jam bermain</h2>
                    <p class="text-xs text-slate-500">Klik slot hijau sebagai jam mulai.</p>
                </div>
                <p class="mt-1 text-xs text-slate-500">Lama sewa dihitung dari jam berurutan yang masih tersedia.</p>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                    <template x-for="(slot, idx) in slots" :key="slot.jam_mulai">
                        <button
                            type="button"
                            :disabled="!slot.bisa_dipilih"
                            @click="pilihSlot(idx)"
                            :class="kelasKartu(idx, slot)"
                            class="flex flex-col items-start rounded-xl border p-3 text-left transition focus:outline-none"
                        >
                            <div class="flex w-full items-center justify-between gap-1">
                                <span class="font-display text-lg font-bold leading-none tabular-nums" x-text="slot.label_jam"></span>
                            </div>
                            <div class="mt-1 text-xs font-semibold tabular-nums" x-text="formatRupiah(slot.tarif_per_jam)"></div>
                            <div class="mt-2 flex w-full items-center justify-between gap-1">
                                <span
                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                    :class="kelasBadge(idx, slot)"
                                    x-text="labelStatus(idx, slot)"
                                ></span>
                                <span class="text-[10px] uppercase tracking-wide opacity-75" x-show="slot.kategori_jam" x-text="slot.kategori_jam"></span>
                            </div>
                            <p class="mt-1 w-full truncate text-[10px] opacity-80" x-show="slot.keterangan" x-text="slot.keterangan"></p>
                        </button>
                    </template>
                </div>
            </section>

            <aside class="sticky top-20 rounded-2xl border border-[#DCE7E1] bg-white p-5 sm:p-6 lg:col-span-4">
                <h2 class="font-display text-2xl font-bold text-[#0B241E]">Ringkasan pilihan</h2>

                <form method="POST" action="{{ route('lapangan.siapkan') }}" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="id_lapangan" value="{{ $lapangan->id_lapangan }}">
                    <input type="hidden" name="tanggal_main" value="{{ $tanggal }}">
                    <input type="hidden" name="jam_mulai" :value="jamMulaiTerpilih">

                    <dl class="space-y-2 rounded-xl border border-[#E9F0EC] bg-[#F7FAF8] p-3.5 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Tanggal</dt>
                            <dd class="font-semibold text-[#0B241E]">{{ \App\Support\Format::tanggal($tanggal) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Jam mulai</dt>
                            <dd class="font-semibold text-[#0B241E] tabular-nums" x-text="jamMulaiTerpilih || 'Belum dipilih'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Jam selesai</dt>
                            <dd class="font-semibold text-[#0B241E] tabular-nums" x-text="jamSelesaiTerpilih || '-'"></dd>
                        </div>
                    </dl>

                    <div>
                        <label for="lama_sewa" class="block text-xs font-medium text-slate-600">Lama sewa (jam berurutan)</label>
                        <select
                            id="lama_sewa"
                            name="lama_sewa"
                            x-model.number="lamaSewa"
                            :disabled="indeksMulai === null"
                            class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] bg-white px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200 disabled:bg-slate-100"
                        >
                            <template x-for="n in maksimalBerurutan" :key="n">
                                <option :value="n" x-text="n + ' jam'"></option>
                            </template>
                            <template x-if="indeksMulai === null">
                                <option value="1">Pilih jam mulai dahulu</option>
                            </template>
                        </select>
                    </div>

                    <div class="flex items-center justify-between border-t border-[#E9F0EC] pt-3">
                        <span class="text-sm font-medium text-slate-600">Perkiraan total</span>
                        <span class="font-display text-2xl font-bold leading-none text-emerald-800 tabular-nums" x-text="formatRupiah(estimasiTotal)"></span>
                    </div>

                    <x-btn-primary
                        class="w-full"
                        loadingText="Memproses pilihan..."
                        x-bind:disabled="indeksMulai === null"
                    >
                        Lanjut ke ringkasan
                    </x-btn-primary>

                    @guest
                        <p class="text-center text-[11px] leading-relaxed text-slate-500">
                            Anda akan diarahkan masuk atau daftar sebelum mengonfirmasi pemesanan.
                        </p>
                    @endguest
                </form>
            </aside>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function pemilihSlot(slotsAwal) {
    return {
        slots: slotsAwal,
        indeksMulai: null,
        lamaSewa: 1,

        get maksimalBerurutan() {
            if (this.indeksMulai === null) return 0;
            let count = 0;
            for (let i = this.indeksMulai; i < this.slots.length; i++) {
                if (this.slots[i].bisa_dipilih) {
                    count++;
                } else {
                    break;
                }
            }
            return count;
        },

        get jamMulaiTerpilih() {
            return this.indeksMulai !== null ? this.slots[this.indeksMulai].jam_mulai : '';
        },

        get jamSelesaiTerpilih() {
            if (this.indeksMulai === null) return '';
            const akhirIdx = this.indeksMulai + this.lamaSewa - 1;
            return this.slots[akhirIdx] ? this.slots[akhirIdx].jam_selesai : '';
        },

        get estimasiTotal() {
            if (this.indeksMulai === null) return 0;
            let total = 0;
            for (let i = this.indeksMulai; i < this.indeksMulai + this.lamaSewa; i++) {
                if (this.slots[i]) {
                    total += Number(this.slots[i].tarif_per_jam || 0);
                }
            }
            return total;
        },

        pilihSlot(idx) {
            if (!this.slots[idx].bisa_dipilih) return;
            this.indeksMulai = idx;
            if (this.lamaSewa > this.maksimalBerurutan || this.lamaSewa < 1) {
                this.lamaSewa = 1;
            }
        },

        adalahDipilih(idx) {
            if (this.indeksMulai === null) return false;
            return idx >= this.indeksMulai && idx < (this.indeksMulai + this.lamaSewa);
        },

        kelasKartu(idx, slot) {
            if (this.adalahDipilih(idx)) {
                return 'border-[#0B241E] bg-[#0B241E] text-white ring-2 ring-emerald-300';
            }
            if (slot.status === 'tersedia') {
                return 'border-[#CDE7DC] bg-[#EFF8F4] text-[#0B241E] hover:border-emerald-400 hover:bg-emerald-100 cursor-pointer';
            }
            if (slot.status === 'terisi') {
                return 'border-rose-200 bg-rose-50 text-rose-900 cursor-not-allowed opacity-90';
            }
            return 'border-[#D6DFDB] bg-[#EDF1EF] text-slate-500 cursor-not-allowed';
        },

        kelasBadge(idx, slot) {
            if (this.adalahDipilih(idx)) return 'bg-emerald-400 text-[#062018]';
            if (slot.status === 'tersedia') return 'bg-emerald-200 text-emerald-900';
            if (slot.status === 'terisi') return 'bg-rose-200 text-rose-900';
            return 'bg-slate-300 text-slate-700';
        },

        labelStatus(idx, slot) {
            if (this.adalahDipilih(idx)) return 'Dipilih';
            if (slot.status === 'tersedia') return 'Tersedia';
            if (slot.status === 'terisi') return 'Terisi';
            return 'Tutup';
        },

        formatRupiah(nilai) {
            if (nilai === null || nilai === undefined) return '-';
            return 'Rp ' + Number(nilai).toLocaleString('id-ID');
        }
    };
}
</script>
@endpush
