@extends('layouts.admin')

@section('title', "Jam Operasional {$lapangan->nama_lapangan} — Futcanza")
@section('header', "Jam Operasional: {$lapangan->nama_lapangan}")

@section('content')
<div class="max-w-3xl">
    <div class="mb-4">
        <a href="{{ route('admin.lapangan.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Daftar Lapangan</a>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="mb-5 text-sm text-slate-600">Centang hari saat lapangan beroperasi dan tentukan jam buka serta jam tutup.</p>

        <form method="POST" action="{{ route('admin.jam-operasional.update', $lapangan) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="overflow-hidden rounded-xl border border-slate-200">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Hari</th>
                            <th class="px-4 py-3">Buka?</th>
                            <th class="px-4 py-3">Jam Buka</th>
                            <th class="px-4 py-3">Jam Tutup</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($daftarHari as $kodeHari => $labelHari)
                            @php
                                $dataHari = $jamPerHari->get($kodeHari);
                                $buka = old("jadwal.{$kodeHari}.buka", $dataHari ? '1' : '0');
                                $jamBuka = old("jadwal.{$kodeHari}.jam_buka", $dataHari ? \App\Support\Format::jam($dataHari->jam_buka) : '08:00');
                                $jamTutup = old("jadwal.{$kodeHari}.jam_tutup", $dataHari ? \App\Support\Format::jam($dataHari->jam_tutup) : '23:00');
                            @endphp
                            <tr>
                                <td class="px-4 py-3 font-semibold text-slate-800">{{ $labelHari }}</td>
                                <td class="px-4 py-3">
                                    <input type="hidden" name="jadwal[{{ $kodeHari }}][buka]" value="0">
                                    <input
                                        type="checkbox"
                                        name="jadwal[{{ $kodeHari }}][buka]"
                                        value="1"
                                        @checked($buka == '1')
                                        class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500"
                                    >
                                </td>
                                <td class="px-4 py-3">
                                    <input
                                        type="time"
                                        name="jadwal[{{ $kodeHari }}][jam_buka]"
                                        value="{{ $jamBuka }}"
                                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                                    >
                                </td>
                                <td class="px-4 py-3">
                                    <input
                                        type="time"
                                        name="jadwal[{{ $kodeHari }}][jam_tutup]"
                                        value="{{ $jamTutup }}"
                                        class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm"
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="flex gap-3 pt-2">
                <x-btn-primary loadingText="Menyimpan...">Simpan Jam Operasional</x-btn-primary>
                <x-btn-secondary href="{{ route('admin.lapangan.index') }}">Batal</x-btn-secondary>
            </div>
        </form>
    </div>
</div>
@endsection
