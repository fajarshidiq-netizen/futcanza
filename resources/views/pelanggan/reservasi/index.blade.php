@extends('layouts.app')

@section('title', 'Reservasi Saya | Futcanza')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
    <div class="flex flex-col gap-4 border-b border-[#DCE7E1] pb-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-display text-4xl font-bold leading-none text-[#0B241E] sm:text-5xl">Reservasi saya</h1>
            <p class="mt-2 text-sm text-slate-600">Pantau status pembayaran QRIS dan riwayat reservasi Anda.</p>
        </div>
        <a href="{{ route('lapangan.index') }}" class="inline-flex shrink-0 items-center justify-center rounded-xl bg-[#0B241E] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#123A30]">
            Pesan lapangan baru
        </a>
    </div>

    <div class="mt-6 flex flex-wrap gap-2">
        <a href="{{ route('pelanggan.reservasi.index') }}"
           class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $statusAktif === '' ? 'border-[#0B241E] bg-[#0B241E] text-white' : 'border-[#CBDAD3] bg-white text-slate-700 hover:border-emerald-400 hover:text-emerald-800' }}">
            Semua
        </a>
        @foreach (\App\Models\Reservasi::DAFTAR_STATUS as $kode => $label)
            <a href="{{ route('pelanggan.reservasi.index', ['status' => $kode]) }}"
               class="rounded-full border px-3.5 py-1.5 text-xs font-semibold transition {{ $statusAktif === $kode ? 'border-[#0B241E] bg-[#0B241E] text-white' : 'border-[#CBDAD3] bg-white text-slate-700 hover:border-emerald-400 hover:text-emerald-800' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="mt-6 space-y-4">
        @forelse ($daftarReservasi as $reservasi)
            <article class="flex flex-col gap-4 rounded-2xl border border-[#DCE7E1] bg-white p-5 transition hover:border-emerald-300 md:flex-row md:items-center md:justify-between">
                <div class="min-w-0 space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="font-mono text-sm font-bold text-[#0B241E]">{{ $reservasi->kode_reservasi }}</span>
                        <x-status-badge :status="$reservasi->status_reservasi" />
                    </div>
                    <h2 class="font-display text-2xl font-bold leading-tight text-[#0B241E]">{{ $reservasi->lapangan->nama_lapangan }}</h2>
                    <div class="text-sm text-slate-600">
                        {{ \App\Support\Format::tanggalHari($reservasi->tanggal_main) }}
                        &middot;
                        {{ \App\Support\Format::jam($reservasi->jam_mulai) }}–{{ \App\Support\Format::jam($reservasi->jam_selesai) }} WIB
                        ({{ $reservasi->lama_sewa }} jam)
                    </div>
                </div>

                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    <div class="text-left md:text-right">
                        <div class="text-xs text-slate-500">
                            {{ $reservasi->opsi_pembayaran === 'lunas' ? 'Lunas' : 'DP' }}:
                            <strong class="text-emerald-800 tabular-nums">{{ \App\Support\Format::rupiah($reservasi->opsi_pembayaran === 'lunas' ? $reservasi->total_biaya : $reservasi->nominal_dp) }}</strong>
                        </div>
                        <div class="font-display text-xl font-bold leading-tight text-[#0B241E] tabular-nums">Total {{ \App\Support\Format::rupiah($reservasi->total_biaya) }}</div>
                        @if ($reservasi->status_reservasi === 'menunggu_pembayaran')
                            <div class="text-[11px] font-medium text-amber-700">Menunggu pembayaran QRIS</div>
                        @endif
                    </div>

                    <a href="{{ route('pelanggan.reservasi.show', $reservasi) }}"
                       class="inline-flex items-center justify-center rounded-xl border border-[#CBDAD3] bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition hover:border-emerald-400 hover:text-emerald-800">
                        Detail reservasi
                    </a>
                </div>
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-[#CBDAD3] bg-white p-10 text-center">
                <p class="font-display text-2xl font-bold text-[#0B241E]">Belum ada reservasi</p>
                <p class="mt-1 text-sm text-slate-500">
                    <a href="{{ route('lapangan.index') }}" class="font-semibold text-emerald-800 hover:underline">Cari jadwal lapangan sekarang</a> untuk mulai bermain.
                </p>
            </div>
        @endforelse
    </div>

    <div class="mt-6">
        {{ $daftarReservasi->links() }}
    </div>
</div>
@endsection
