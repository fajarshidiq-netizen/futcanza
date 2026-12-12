@extends('layouts.app')

@section('title', "Jadwal {$lapangan->nama_lapangan} — Futcanza")

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-8">
    <div class="mb-4">
        <a href="{{ route('lapangan.index', ['tanggal' => $tanggal]) }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Daftar Lapangan</a>
    </div>

    <!-- Header Lapangan -->
    <div class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">{{ $lapangan->nama_lapangan }}</h1>
                <p class="mt-1 text-sm text-slate-600">{{ $lapangan->deskripsi }}</p>
                @if ($operasional)
                    <p class="mt-2 text-xs font-medium text-slate-500">
                        Jam Operasional ({{ \App\Support\Format::tanggalHari($tanggal) }}):
                        <span class="text-slate-800 font-semibold">{{ \App\Support\Format::jam($operasional->jam_buka) }} – {{ \App\Support\Format::jam($operasional->jam_tutup) }} WIB</span>
                    </p>
                @endif
            </div>

            <form method="GET" action="{{ route('lapangan.jadwal', $lapangan) }}" class="flex items-end gap-2">
                <div>
                    <label for="tanggal" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Pilih Tanggal</label>
                    <input
                        id="tanggal"
                        name="tanggal"
                        type="date"
                        min="{{ now()->toDateString() }}"
                        value="{{ $tanggal }}"
                        onchange="this.form.submit()"
                        class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                    >
                </div>
            </form>
        </div>

        <!-- Legenda Warna Status (sesuai spesifikasi bagian 4) -->
        <div class="mt-5 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-3 text-xs">
            <span class="font-semibold text-slate-500 mr-1">Keterangan Status:</span>
            <x-status-badge status="tersedia" />
            <x-status-badge status="dipilih" />
            <x-status-badge status="terisi" />
            <x-status-badge status="diblokir" />
            <x-status-badge status="tutup" />
        </div>
    </div>

    @if (! $operasional || count($slots) === 0)
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
            Lapangan tidak beroperasi atau belum memiliki jadwal pada tanggal <strong>{{ \App\Support\Format::tanggalHari($tanggal) }}</strong>.
        </div>
    @else
        <div
            x-data="pemilihSlot(@js($slots))"
            class="grid gap-6 lg:grid-cols-12 items-start"
        >
            <!-- Grid Slot Jam -->
            <div class="lg:col-span-8 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 mb-1">Pilih Jam Bermain</h2>
                <p class="text-xs text-slate-500 mb-4">Klik slot hijau sebagai jam mulai, lalu atur lama sewa (jam berurutan).</p>

                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                    <template x-for="(slot, idx) in slots" :key="slot.jam_mulai">
                        <button
                            type="button"
                            :disabled="!slot.bisa_dipilih"
                            @click="pilihSlot(idx)"
                            :class="kelasKartu(idx, slot)"
                            class="flex flex-col items-start rounded-xl border p-3 text-left transition focus:outline-none"
                        >
                            <div class="flex w-full items-center justify-between gap-1">
                                <span class="text-sm font-bold" x-text="slot.label_jam"></span>
                            </div>
                            <div class="mt-1 text-xs font-semibold" x-text="formatRupiah(slot.tarif_per_jam)"></div>
                            <div class="mt-2 flex items-center justify-between w-full gap-1">
                                <span
                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                                    :class="kelasBadge(idx, slot)"
                                    x-text="labelStatus(idx, slot)"
                                ></span>
                                <span class="text-[10px] uppercase tracking-wide opacity-75" x-show="slot.kategori_jam" x-text="slot.kategori_jam"></span>
                            </div>
                            <p class="mt-1 text-[10px] opacity-80 truncate w-full" x-show="slot.keterangan" x-text="slot.keterangan"></p>
                        </button>
                    </template>
                </div>
            </div>

            <!-- Panel Pilihan & Ringkasan Cepat -->
            <div class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm sticky top-20">
                <h2 class="text-base font-bold text-slate-900 mb-4">Ringkasan Pilihan</h2>

                <form method="POST" action="{{ route('lapangan.siapkan') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="id_lapangan" value="{{ $lapangan->id_lapangan }}">
                    <input type="hidden" name="tanggal_main" value="{{ $tanggal }}">
                    <input type="hidden" name="jam_mulai" :value="jamMulaiTerpilih">

                    <div class="rounded-xl bg-slate-50 p-3.5 text-sm space-y-2">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Tanggal</span>
                            <span class="font-semibold text-slate-800">{{ \App\Support\Format::tanggal($tanggal) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Jam Mulai</span>
                            <span class="font-semibold text-slate-800" x-text="jamMulaiTerpilih || 'Belum dipilih'"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-500">Jam Selesai</span>
                            <span class="font-semibold text-slate-800" x-text="jamSelesaiTerpilih || '-'"></span>
                        </div>
                    </div>

                    <div>
                        <label for="lama_sewa" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Lama Sewa (Jam Berurutan)</label>
                        <select
                            id="lama_sewa"
                            name="lama_sewa"
                            x-model.number="lamaSewa"
                            :disabled="indeksMulai === null"
                            class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200 disabled:bg-slate-100"
                        >
                            <template x-for="n in maksimalBerurutan" :key="n">
                                <option :value="n" x-text="n + ' Jam'"></option>
                            </template>
                            <template x-if="indeksMulai === null">
                                <option value="1">Pilih jam mulai dahulu</option>
                            </template>
                        </select>
                    </div>

                    <div class="border-t border-slate-200 pt-3 flex items-center justify-between">
                        <span class="text-sm font-medium text-slate-600">Perkiraan Total</span>
                        <span class="text-lg font-extrabold text-emerald-700" x-text="formatRupiah(estimasiTotal)"></span>
                    </div>

                    <x-btn-primary
                        class="w-full"
                        loadingText="Memproses pilihan..."
                        x-bind:disabled="indeksMulai === null"
                    >
                        Lanjut ke Ringkasan
                    </x-btn-primary>

                    @guest
                        <p class="text-[11px] text-center text-slate-500">
                            Anda akan diarahkan untuk masuk/daftar terlebih dahulu sebelum konfirmasi pemesanan.
                        </p>
                    @endguest
                </form>
            </div>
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
                return 'border-blue-700 bg-blue-600 text-white shadow-md ring-2 ring-blue-300';
            }
            if (slot.status === 'tersedia') {
                return 'border-emerald-200 bg-emerald-50 text-emerald-950 hover:border-emerald-400 hover:bg-emerald-100 cursor-pointer';
            }
            if (slot.status === 'terisi') {
                return 'border-rose-200 bg-rose-50 text-rose-900 cursor-not-allowed opacity-90';
            }
            return 'border-slate-800 bg-slate-700 text-slate-100 cursor-not-allowed opacity-90';
        },

        kelasBadge(idx, slot) {
            if (this.adalahDipilih(idx)) return 'bg-blue-800 text-white';
            if (slot.status === 'tersedia') return 'bg-emerald-200 text-emerald-900';
            if (slot.status === 'terisi') return 'bg-rose-200 text-rose-900';
            return 'bg-slate-900 text-slate-200';
        },

        labelStatus(idx, slot) {
            if (this.adalahDipilih(idx)) return 'Dipilih';
            if (slot.status === 'tersedia') return 'Tersedia';
            if (slot.status === 'terisi') return 'Terisi';
            if (slot.status === 'diblokir') return 'Diblokir';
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
