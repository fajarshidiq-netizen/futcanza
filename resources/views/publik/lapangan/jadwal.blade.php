@extends('layouts.app')

@section('title', "Jadwal {$lapangan->nama_lapangan} | Futcanza")

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
    <div class="mb-5">
        <a href="{{ route('lapangan.index', ['tanggal' => $tanggal]) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-blue-800 hover:underline">&larr; Kembali ke daftar lapangan</a>
    </div>

    <header class="relative overflow-hidden rounded-3xl bg-[#10233F] px-5 py-6 text-white sm:px-7 sm:py-7">
        <svg class="pointer-events-none absolute -right-16 -top-16 h-[320px] w-[320px] text-blue-300/10" viewBox="0 0 320 320" fill="none" aria-hidden="true">
            <rect x="1" y="1" width="318" height="318" rx="24" stroke="currentColor" stroke-width="3"/>
            <line x1="160" y1="1" x2="160" y2="319" stroke="currentColor" stroke-width="3"/>
            <circle cx="160" cy="160" r="56" stroke="currentColor" stroke-width="3"/>
            <circle cx="160" cy="160" r="5" fill="currentColor"/>
            <rect x="1" y="86" width="52" height="148" stroke="currentColor" stroke-width="3"/>
            <rect x="267" y="86" width="52" height="148" stroke="currentColor" stroke-width="3"/>
        </svg>

        <div class="relative flex flex-col gap-5 md:flex-row md:items-end md:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-medium text-blue-200/80">Jadwal lapangan</p>
                <h1 class="mt-1 font-display text-4xl font-bold leading-none sm:text-5xl">{{ $lapangan->nama_lapangan }}</h1>
                @if ($lapangan->deskripsi)
                    <p class="mt-2 max-w-xl text-sm leading-relaxed text-blue-50/75">{{ $lapangan->deskripsi }}</p>
                @endif
                <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-xs text-blue-100/70">
                    <span>{{ \App\Support\Format::tanggalHari($tanggal) }}</span>
                    @if ($operasional)
                        <span>Buka {{ \App\Support\Format::jam($operasional->jam_buka) }}–{{ \App\Support\Format::jam($operasional->jam_tutup) }} WIB</span>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('lapangan.jadwal', $lapangan) }}" class="shrink-0">
                <label for="tanggal" class="block text-xs font-medium text-blue-100/70">Ganti tanggal</label>
                <input
                    id="tanggal"
                    name="tanggal"
                    type="date"
                    min="{{ now()->toDateString() }}"
                    value="{{ $tanggal }}"
                    onchange="this.form.submit()"
                    class="mt-1.5 rounded-lg border border-white/20 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-300 focus:outline-none focus:ring-2 focus:ring-blue-300/40"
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
        <div class="mt-4 rounded-2xl border border-dashed border-[#CBD8E6] bg-white p-10 text-center">
            <p class="font-display text-2xl font-bold text-[#10233F]">Tidak ada jadwal pada tanggal ini</p>
            <p class="mt-1 text-sm text-slate-500">Lapangan tidak beroperasi atau belum memiliki jadwal untuk {{ \App\Support\Format::tanggalHari($tanggal) }}.</p>
            <a href="{{ route('lapangan.index', ['tanggal' => $tanggal]) }}" class="mt-3 inline-block text-sm font-semibold text-blue-800 hover:underline">Pilih lapangan lain</a>
        </div>
    @else
        <div
            x-data="pemilihSlot(@js($slots), @js($serverNowMs))"
            class="mt-4 grid items-start gap-6 lg:grid-cols-12"
        >
            <section class="rounded-2xl border border-[#DCE5F0] bg-white p-5 sm:p-6 lg:col-span-8">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="font-display text-2xl font-bold text-[#10233F]">Pilih jam bermain</h2>
                    <p class="text-xs text-slate-500">
                        Waktu sekarang (WIB): <span class="font-semibold tabular-nums text-[#10233F]" x-text="jamSekarang"></span>
                    </p>
                </div>
                <p class="mt-1 text-xs text-slate-500">Klik slot biru sebagai jam mulai. Slot yang jam mulainya sudah lewat otomatis ditutup secara real-time.</p>

                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                    <template x-for="(slot, idx) in slots" :key="slot.jam_mulai">
                        <button
                            type="button"
                            :disabled="!slotBisa(slot)"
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
                            <p class="mt-1 w-full truncate text-[10px] opacity-80" x-show="keteranganSlot(slot)" x-text="keteranganSlot(slot)"></p>
                        </button>
                    </template>
                </div>
            </section>

            <aside class="sticky top-20 rounded-2xl border border-[#DCE5F0] bg-white p-5 sm:p-6 lg:col-span-4">
                <h2 class="font-display text-2xl font-bold text-[#10233F]">Ringkasan pilihan</h2>

                <form method="POST" action="{{ route('lapangan.siapkan') }}" class="mt-4 space-y-4">
                    @csrf
                    <input type="hidden" name="id_lapangan" value="{{ $lapangan->id_lapangan }}">
                    <input type="hidden" name="tanggal_main" value="{{ $tanggal }}">
                    <input type="hidden" name="jam_mulai" :value="jamMulaiTerpilih">

                    <dl class="space-y-2 rounded-xl border border-[#E9F0F8] bg-[#F7FAFD] p-3.5 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Tanggal</dt>
                            <dd class="font-semibold text-[#10233F]">{{ \App\Support\Format::tanggal($tanggal) }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Jam mulai</dt>
                            <dd class="font-semibold text-[#10233F] tabular-nums" x-text="jamMulaiTerpilih || 'Belum dipilih'"></dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-slate-500">Jam selesai</dt>
                            <dd class="font-semibold text-[#10233F] tabular-nums" x-text="jamSelesaiTerpilih || '-'"></dd>
                        </div>
                    </dl>

                    <div>
                        <label for="lama_sewa" class="block text-xs font-medium text-slate-600">Lama sewa (jam berurutan)</label>
                        <select
                            id="lama_sewa"
                            name="lama_sewa"
                            x-model.number="lamaSewa"
                            :disabled="indeksMulai === null"
                            class="mt-1.5 w-full rounded-lg border border-[#C9D6E5] bg-white px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200 disabled:bg-slate-100"
                        >
                            <template x-for="n in maksimalBerurutan" :key="n">
                                <option :value="n" x-text="n + ' jam'"></option>
                            </template>
                            <template x-if="indeksMulai === null">
                                <option value="1">Pilih jam mulai dahulu</option>
                            </template>
                        </select>
                    </div>

                    <div class="flex items-center justify-between border-t border-[#E9F0F8] pt-3">
                        <span class="text-sm font-medium text-slate-600">Perkiraan total</span>
                        <span class="font-display text-2xl font-bold leading-none text-blue-800 tabular-nums" x-text="formatRupiah(estimasiTotal)"></span>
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
function pemilihSlot(slotsAwal, serverNowMs) {
    return {
        slots: slotsAwal,
        indeksMulai: null,
        lamaSewa: 1,
        _serverMs: Number(serverNowMs) || Date.now(),
        _klienMs: Date.now(),
        _detak: null,
        sekarangMs: Number(serverNowMs) || Date.now(),

        init() {
            // Sinkronkan jam tampilan dengan jam server, lalu perbarui tiap detik.
            this._detak = setInterval(() => this.perbaruiWaktu(), 1000);
        },

        destroy() {
            if (this._detak) clearInterval(this._detak);
        },

        perbaruiWaktu() {
            this.sekarangMs = this._serverMs + (Date.now() - this._klienMs);

            if (this.indeksMulai !== null) {
                if (!this.slots[this.indeksMulai] || !this.slotBisa(this.slots[this.indeksMulai])) {
                    this.indeksMulai = null;
                    this.lamaSewa = 1;
                } else if (this.lamaSewa > this.maksimalBerurutan) {
                    this.lamaSewa = 1;
                }
            }
        },

        get jamSekarang() {
            return new Date(this.sekarangMs).toLocaleTimeString('id-ID', {
                timeZone: 'Asia/Jakarta',
                hour12: false,
            });
        },

        slotBisa(slot) {
            if (!slot || !slot.bisa_dipilih) return false;
            const mulai = Number(slot.mulai_ms || 0);
            return mulai === 0 || mulai > this.sekarangMs;
        },

        slotLewat(slot) {
            const mulai = Number(slot.mulai_ms || 0);
            return mulai > 0 && mulai <= this.sekarangMs;
        },

        statusEfektif(idx, slot) {
            if (this.adalahDipilih(idx)) return 'dipilih';
            if (slot.status === 'tersedia' && this.slotLewat(slot)) return 'tutup';
            return slot.status;
        },

        keteranganSlot(slot) {
            if (slot.status === 'tersedia' && this.slotLewat(slot)) return 'Waktu sudah lewat';
            return slot.keterangan || '';
        },

        get maksimalBerurutan() {
            if (this.indeksMulai === null) return 0;
            let count = 0;
            for (let i = this.indeksMulai; i < this.slots.length; i++) {
                if (this.slotBisa(this.slots[i])) {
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
            if (!this.slotBisa(this.slots[idx])) return;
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
                return 'border-[#10233F] bg-[#10233F] text-white ring-2 ring-blue-300';
            }
            const status = this.statusEfektif(idx, slot);
            if (status === 'tersedia') {
                return 'border-[#CFE0F5] bg-[#EFF6FE] text-[#10233F] hover:border-blue-400 hover:bg-blue-100 cursor-pointer';
            }
            if (status === 'terisi') {
                return 'border-rose-200 bg-rose-50 text-rose-900 cursor-not-allowed opacity-90';
            }
            return 'border-[#D8E1EC] bg-[#EDF2F8] text-slate-500 cursor-not-allowed';
        },

        kelasBadge(idx, slot) {
            if (this.adalahDipilih(idx)) return 'bg-blue-400 text-[#0A1628]';
            const status = this.statusEfektif(idx, slot);
            if (status === 'tersedia') return 'bg-blue-200 text-blue-900';
            if (status === 'terisi') return 'bg-rose-200 text-rose-900';
            return 'bg-slate-300 text-slate-700';
        },

        labelStatus(idx, slot) {
            if (this.adalahDipilih(idx)) return 'Dipilih';
            const status = this.statusEfektif(idx, slot);
            if (status === 'tersedia') return 'Tersedia';
            if (status === 'terisi') return 'Terisi';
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
