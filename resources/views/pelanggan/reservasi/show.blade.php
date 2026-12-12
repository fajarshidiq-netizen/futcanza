@extends('layouts.app')

@section('title', "Detail Reservasi {$reservasi->kode_reservasi} — Futcanza")

@section('content')
<div class="mx-auto max-w-5xl px-4 sm:px-6 py-8">
    <div class="mb-4 flex items-center justify-between gap-2">
        <a href="{{ route('pelanggan.reservasi.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Daftar Reservasi</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Informasi Utama -->
        <div class="lg:col-span-7 space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Kode Reservasi</div>
                        <h1 class="font-mono text-2xl font-extrabold text-slate-900">{{ $reservasi->kode_reservasi }}</h1>
                    </div>
                    <x-status-badge :status="$reservasi->status_reservasi" ukuran="md" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2 rounded-xl bg-slate-50 p-4 text-sm">
                    <div>
                        <div class="text-xs text-slate-500">Lapangan</div>
                        <div class="font-bold text-slate-900">{{ $reservasi->lapangan->nama_lapangan }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Tanggal Main</div>
                        <div class="font-bold text-slate-900">{{ \App\Support\Format::tanggalHari($reservasi->tanggal_main) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Jam Bermain</div>
                        <div class="font-bold text-slate-900">
                            {{ \App\Support\Format::jam($reservasi->jam_mulai) }} – {{ \App\Support\Format::jam($reservasi->jam_selesai) }} WIB
                            ({{ $reservasi->lama_sewa }} jam)
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Dibuat Pada</div>
                        <div class="font-semibold text-slate-800">{{ \App\Support\Format::tanggalWaktu($reservasi->waktu_dibuat) }}</div>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wide text-slate-600 mb-3">Rincian Tarif Per Jam</h2>
                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5">Jam Mulai</th>
                                    <th class="px-4 py-2.5">Kategori</th>
                                    <th class="px-4 py-2.5 text-right">Tarif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($reservasi->rincian as $item)
                                    <tr>
                                        <td class="px-4 py-2.5 font-medium text-slate-800">{{ \App\Support\Format::jam($item->jam_mulai) }}</td>
                                        <td class="px-4 py-2.5">Jam {{ ucfirst($item->kategori_jam) }}</td>
                                        <td class="px-4 py-2.5 text-right font-semibold">{{ \App\Support\Format::rupiah($item->tarif_diterapkan) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Riwayat Status -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 mb-4">Riwayat Status Reservasi</h2>
                <ol class="space-y-4">
                    @foreach ($reservasi->riwayatTransaksi as $riwayat)
                        <li class="flex items-start gap-3 border-l-2 border-emerald-500 pl-4">
                            <div class="flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-status-badge :status="$riwayat->status_sesudah" />
                                    <span class="text-xs text-slate-400">{{ \App\Support\Format::tanggalWaktu($riwayat->waktu_perubahan) }}</span>
                                </div>
                                @if ($riwayat->keterangan)
                                    <p class="mt-1 text-sm text-slate-700">{{ $riwayat->keterangan }}</p>
                                @endif
                                <p class="mt-0.5 text-xs text-slate-400">
                                    Oleh: {{ $riwayat->pengguna ? $riwayat->pengguna->nama : 'Sistem Otomatis' }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        <!-- Informasi Pembayaran DP & Rekening (bagian FTC-004) -->
        <div class="lg:col-span-5 space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                <h2 class="text-base font-bold text-slate-900">Informasi Pembayaran DP</h2>

                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 space-y-2 text-sm">
                    <div class="flex justify-between text-slate-700">
                        <span>Total Biaya</span>
                        <span class="font-bold text-slate-900">{{ \App\Support\Format::rupiah($reservasi->total_biaya) }}</span>
                    </div>
                    <div class="flex justify-between text-emerald-900 text-base font-extrabold pt-2 border-t border-emerald-200">
                        <span>Nominal DP Wajib Transfer</span>
                        <span>{{ \App\Support\Format::rupiah($reservasi->nominal_dp) }}</span>
                    </div>
                    <div class="flex justify-between text-xs text-slate-600">
                        <span>Sisa Pelunasan di Lokasi</span>
                        <span>{{ \App\Support\Format::rupiah($reservasi->sisaPembayaran()) }}</span>
                    </div>
                </div>

                @if ($reservasi->status_reservasi === 'menunggu_pembayaran')
                    <div
                        class="rounded-xl border border-amber-200 bg-amber-50 p-4"
                        x-data="hitungMundur('{{ $reservasi->batas_waktu_bayar->toIso8601String() }}')"
                        x-init="mulai()"
                    >
                        <div class="text-xs font-semibold uppercase tracking-wide text-amber-800">Sisa Waktu Pembayaran</div>
                        <div class="mt-1 font-mono text-2xl font-extrabold text-amber-900" x-text="teksWaktu"></div>
                        <div class="mt-1 text-xs text-amber-700">
                            Batas akhir: {{ \App\Support\Format::tanggalWaktu($reservasi->batas_waktu_bayar) }} WIB
                        </div>
                    </div>
                @endif

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2" x-data="{ tersalin: false }">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Transfer ke Rekening</div>
                    <div class="text-sm font-bold text-slate-900">{{ $rekening['bank'] }} — {{ $rekening['atas_nama'] }}</div>
                    <div class="flex items-center justify-between gap-2 rounded-lg bg-white border border-slate-200 px-3 py-2">
                        <span class="font-mono text-base font-bold text-slate-900">{{ $rekening['nomor'] }}</span>
                        <button
                            type="button"
                            @click="navigator.clipboard.writeText('{{ $rekening['nomor'] }}'); tersalin = true; setTimeout(() => tersalin = false, 2000)"
                            class="rounded-md bg-slate-900 px-2.5 py-1 text-xs font-semibold text-white hover:bg-slate-700"
                        >
                            <span x-show="!tersalin">Salin</span>
                            <span x-show="tersalin" x-cloak>Tersalin!</span>
                        </button>
                    </div>
                </div>

                <div class="rounded-xl border border-blue-200 bg-blue-50 p-3.5 text-xs text-blue-800">
                    Fitur unggah bukti transfer DP akan tersedia pada tahap berikutnya (Sprint 2). Saat ini Anda dapat menunjukkan kode reservasi <strong>{{ $reservasi->kode_reservasi }}</strong> kepada admin.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function hitungMundur(isoBatas) {
    return {
        teksWaktu: 'Menghitung...',
        timer: null,
        mulai() {
            const target = new Date(isoBatas).getTime();
            const perbarui = () => {
                const selisih = target - Date.now();
                if (selisih <= 0) {
                    this.teksWaktu = '00:00:00 (Waktu Habis)';
                    if (this.timer) clearInterval(this.timer);
                    return;
                }
                const jam = Math.floor(selisih / (1000 * 60 * 60));
                const menit = Math.floor((selisih % (1000 * 60 * 60)) / (1000 * 60));
                const detik = Math.floor((selisih % (1000 * 60)) / 1000);
                this.teksWaktu = [jam, menit, detik]
                    .map(v => String(v).padStart(2, '0'))
                    .join(':');
            };
            perbarui();
            this.timer = setInterval(perbarui, 1000);
        }
    };
}
</script>
@endpush
