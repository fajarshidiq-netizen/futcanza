@extends('layouts.admin')

@section('title', 'Laporan Pemilik — Futcanza')
@section('header', 'Ringkasan Laporan Pemilik (Hanya-Baca)')

@section('content')
<div class="space-y-6">
    <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
        Anda masuk sebagai <strong>Pemilik</strong> dengan akses hanya-baca. Grafik lengkap, analisis okupansi, dan ekspor laporan (CSV/Excel/PDF) akan dilengkapi pada Sprint 3.
    </div>

    <div class="grid gap-4 sm:grid-cols-2 max-w-2xl">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Reservasi Terkonfirmasi / Selesai</div>
            <div class="mt-2 text-3xl font-extrabold text-slate-900">{{ $totalReservasiAktif }}</div>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nilai Total Reservasi</div>
            <div class="mt-2 text-3xl font-extrabold text-emerald-700">{{ \App\Support\Format::rupiah($estimasiPendapatan) }}</div>
        </div>
    </div>
</div>
@endsection
