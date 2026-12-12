@extends('layouts.admin')

@section('title', 'Dashboard Admin — Futcanza')
@section('header', 'Dashboard Operasional')

@section('content')
<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Reservasi Hari Ini</div>
            <div class="mt-2 text-3xl font-extrabold text-slate-900">{{ $ringkasan['reservasi_hari_ini'] }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wide text-amber-600">Menunggu Pembayaran</div>
            <div class="mt-2 text-3xl font-extrabold text-amber-700">{{ $ringkasan['menunggu_pembayaran'] }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Dikonfirmasi</div>
            <div class="mt-2 text-3xl font-extrabold text-emerald-700">{{ $ringkasan['dikonfirmasi'] }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Lapangan Aktif</div>
            <div class="mt-2 text-3xl font-extrabold text-slate-900">{{ $ringkasan['lapangan_aktif'] }}</div>
        </div>
    </div>

    <div class="flex flex-wrap gap-3">
        <a href="{{ route('admin.reservasi.create') }}" class="inline-flex items-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-emerald-700">
            + Buat Reservasi Manual
        </a>
        <a href="{{ route('admin.blokir-slot.index') }}" class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Blokir Slot Jadwal
        </a>
        <a href="{{ route('admin.lapangan.index') }}" class="inline-flex items-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Kelola Lapangan
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">Jadwal Main Hari Ini</h2>
                <a href="{{ route('admin.reservasi.index', ['tanggal' => today()->toDateString()]) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Lihat semua</a>
            </div>
            <div class="space-y-3">
                @forelse ($reservasiHariIni as $item)
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                        <div>
                            <div class="font-bold text-slate-900">{{ $item->pelanggan->nama_pelanggan }}</div>
                            <div class="text-xs text-slate-500">
                                {{ $item->lapangan->nama_lapangan }} &middot; {{ \App\Support\Format::jam($item->jam_mulai) }}–{{ \App\Support\Format::jam($item->jam_selesai) }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-status-badge :status="$item->status_reservasi" />
                            <a href="{{ route('admin.reservasi.show', $item) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Detail</a>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada reservasi untuk hari ini.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="mb-4 text-base font-bold text-slate-900">Riwayat Perubahan Terbaru</h2>
            <div class="space-y-3">
                @forelse ($riwayatTerbaru as $riwayat)
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono font-bold text-slate-800">{{ $riwayat->reservasi->kode_reservasi ?? '-' }}</span>
                            <x-status-badge :status="$riwayat->status_sesudah" />
                        </div>
                        <p class="mt-1 text-slate-700">{{ $riwayat->keterangan ?? 'Perubahan status' }}</p>
                        <div class="mt-1 text-slate-400">
                            {{ \App\Support\Format::tanggalWaktu($riwayat->waktu_perubahan) }}
                            &middot;
                            Oleh: {{ $riwayat->pengguna ? $riwayat->pengguna->nama : 'Sistem Otomatis' }}
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada riwayat transaksi.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
