@extends('layouts.app')

@section('title', 'Reservasi Saya — Futcanza')

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-8">
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Daftar Reservasi Saya</h1>
            <p class="mt-1 text-sm text-slate-500">Pantau status pemesanan, nominal DP, dan riwayat reservasi Anda.</p>
        </div>
        <a href="{{ route('lapangan.index') }}" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
            + Pesan Lapangan Baru
        </a>
    </div>

    <form method="GET" action="{{ route('pelanggan.reservasi.index') }}" class="mb-6 flex flex-wrap gap-2">
        <a href="{{ route('pelanggan.reservasi.index') }}"
           class="rounded-full px-3.5 py-1.5 text-xs font-semibold border {{ $statusAktif === '' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
            Semua
        </a>
        @foreach (\App\Models\Reservasi::DAFTAR_STATUS as $kode => $label)
            <a href="{{ route('pelanggan.reservasi.index', ['status' => $kode]) }}"
               class="rounded-full px-3.5 py-1.5 text-xs font-semibold border {{ $statusAktif === $kode ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </form>

    <div class="space-y-4">
        @forelse ($daftarReservasi as $reservasi)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="font-mono text-sm font-bold text-slate-900">{{ $reservasi->kode_reservasi }}</span>
                        <x-status-badge :status="$reservasi->status_reservasi" />
                    </div>
                    <h2 class="text-base font-bold text-slate-900">{{ $reservasi->lapangan->nama_lapangan }}</h2>
                    <div class="text-sm text-slate-600">
                        {{ \App\Support\Format::tanggalHari($reservasi->tanggal_main) }}
                        &middot;
                        {{ \App\Support\Format::jam($reservasi->jam_mulai) }} – {{ \App\Support\Format::jam($reservasi->jam_selesai) }} WIB
                        ({{ $reservasi->lama_sewa }} jam)
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="text-left md:text-right">
                        <div class="text-xs text-slate-500">DP: <strong class="text-emerald-700">{{ \App\Support\Format::rupiah($reservasi->nominal_dp) }}</strong></div>
                        <div class="text-sm font-bold text-slate-900">Total: {{ \App\Support\Format::rupiah($reservasi->total_biaya) }}</div>
                        @if ($reservasi->status_reservasi === 'menunggu_pembayaran')
                            <div class="text-[11px] text-amber-700">Batas bayar: {{ \App\Support\Format::tanggalWaktu($reservasi->batas_waktu_bayar) }}</div>
                        @endif
                    </div>

                    <a href="{{ route('pelanggan.reservasi.show', $reservasi) }}"
                       class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        Detail Reservasi
                    </a>
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                Belum ada data reservasi.
                <a href="{{ route('lapangan.index') }}" class="font-semibold text-emerald-700 hover:underline">Cari jadwal lapangan sekarang</a>.
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $daftarReservasi->links() }}
    </div>
</div>
@endsection
