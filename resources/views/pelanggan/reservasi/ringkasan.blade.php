@extends('layouts.app')

@section('title', 'Ringkasan Reservasi — Futcanza')

@section('content')
<div class="mx-auto max-w-3xl px-4 sm:px-6 py-8">
    <div class="mb-4">
        <a href="{{ route('lapangan.jadwal', ['lapangan' => $lapangan->id_lapangan, 'tanggal' => $tanggalMain]) }}" class="text-sm font-medium text-emerald-700 hover:underline">
            &larr; Ubah Pilihan Jam
        </a>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm space-y-6">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Ringkasan Pemesanan Lapangan</h1>
            <p class="mt-1 text-sm text-slate-500">Periksa kembali detail jadwal dan rincian biaya sebelum mengonfirmasi reservasi.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 rounded-xl bg-slate-50 p-4 text-sm">
            <div>
                <div class="text-xs text-slate-500">Lapangan</div>
                <div class="font-bold text-slate-900">{{ $lapangan->nama_lapangan }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Tanggal Main</div>
                <div class="font-bold text-slate-900">{{ \App\Support\Format::tanggalHari($tanggalMain) }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Jam Bermain</div>
                <div class="font-bold text-slate-900">{{ $jamMulai }} – {{ $jamSelesai }} WIB ({{ $lamaSewa }} Jam)</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Batas Waktu Pembayaran DP</div>
                <div class="font-bold text-amber-700">{{ $menitBatas }} menit setelah konfirmasi</div>
            </div>
        </div>

        <div>
            <h2 class="text-sm font-bold uppercase tracking-wide text-slate-600 mb-3">Rincian Tarif Per Jam</h2>
            <div class="overflow-hidden rounded-xl border border-slate-200">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Jam</th>
                            <th class="px-4 py-2.5">Kategori</th>
                            <th class="px-4 py-2.5 text-right">Tarif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($hitung['rincian'] as $baris)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-slate-800">
                                    {{ \App\Support\Format::jam($baris['jam_mulai']) }} – {{ \App\Support\Format::jam($baris['jam_selesai']) }}
                                </td>
                                <td class="px-4 py-2.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $baris['kategori_jam'] === 'sibuk' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-700' }}">
                                        Jam {{ ucfirst($baris['kategori_jam']) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold text-slate-800">
                                    {{ \App\Support\Format::rupiah($baris['tarif_diterapkan']) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 space-y-2 text-sm">
            <div class="flex justify-between text-slate-700">
                <span>Total Biaya Sewa</span>
                <span class="font-bold text-slate-900">{{ \App\Support\Format::rupiah($hitung['total_biaya']) }}</span>
            </div>
            <div class="flex justify-between text-emerald-800 text-base font-extrabold pt-2 border-t border-emerald-200">
                <span>Nominal DP Wajib Transfer ({{ $hitung['persentase_dp'] }}%)</span>
                <span>{{ \App\Support\Format::rupiah($hitung['nominal_dp']) }}</span>
            </div>
            <div class="flex justify-between text-xs text-slate-600">
                <span>Sisa Pelunasan di Lokasi</span>
                <span>{{ \App\Support\Format::rupiah($hitung['total_biaya'] - $hitung['nominal_dp']) }}</span>
            </div>
        </div>

        <form method="POST" action="{{ route('pelanggan.reservasi.store') }}" class="flex flex-col sm:flex-row gap-3 justify-end">
            @csrf
            <input type="hidden" name="id_lapangan" value="{{ $lapangan->id_lapangan }}">
            <input type="hidden" name="tanggal_main" value="{{ $tanggalMain }}">
            <input type="hidden" name="jam_mulai" value="{{ $jamMulai }}">
            <input type="hidden" name="lama_sewa" value="{{ $lamaSewa }}">

            <x-btn-secondary href="{{ route('lapangan.jadwal', ['lapangan' => $lapangan->id_lapangan, 'tanggal' => $tanggalMain]) }}">
                Batal
            </x-btn-secondary>
            <x-btn-primary loadingText="Menyimpan reservasi...">
                Konfirmasi &amp; Buat Reservasi
            </x-btn-primary>
        </form>
    </div>
</div>
@endsection
