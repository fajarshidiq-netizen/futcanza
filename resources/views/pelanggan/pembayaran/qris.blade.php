@extends('layouts.app')

@section('title', "Pembayaran QRIS {$reservasi->kode_reservasi} | Futcanza")

@section('content')
@php
    $orderId = $pembayaran->midtrans_order_id ?: $reservasi->kode_reservasi;
    $grid = 25;
    $d = '';

    $dalamWilayahFinder = function (int $x, int $y, int $ox, int $oy): ?bool {
        if ($x < $ox - 1 || $x > $ox + 7 || $y < $oy - 1 || $y > $oy + 7) {
            return null;
        }

        if ($x < $ox || $x > $ox + 6 || $y < $oy || $y > $oy + 6) {
            return false;
        }

        $tepi = $x === $ox || $x === $ox + 6 || $y === $oy || $y === $oy + 6;
        $tengah = $x >= $ox + 2 && $x <= $ox + 4 && $y >= $oy + 2 && $y <= $oy + 4;

        return $tepi || $tengah;
    };

    for ($y = 0; $y < $grid; $y++) {
        for ($x = 0; $x < $grid; $x++) {
            $nilai = null;

            foreach ([[0, 0], [$grid - 8, 0], [0, $grid - 8]] as [$ox, $oy]) {
                $cek = $dalamWilayahFinder($x, $y, $ox, $oy);
                if ($cek !== null) {
                    $nilai = $cek;
                    break;
                }
            }

            if ($nilai === null) {
                $nilai = (crc32($orderId . ':' . $x . ':' . $y) & 1) === 1;
            }

            if ($nilai) {
                $d .= "M{$x},{$y}h1v1h-1z";
            }
        }
    }

    $labelJenis = $pembayaran->jenis === 'lunas' ? 'Lunas' : 'DP';
@endphp

<div class="mx-auto max-w-4xl px-4 sm:px-6 py-8">
    <div class="mb-5">
        <a href="{{ route('pelanggan.reservasi.show', $reservasi) }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Detail Reservasi</a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#DCE7E1] bg-white">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#DCE7E1] bg-white px-5 py-3">
            <div class="font-display text-xl font-bold leading-none text-[#0B241E]">Pembayaran QRIS</div>
            @if ($simulasi)
                <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-900">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                    Mode simulasi
                </span>
            @else
                <span class="text-xs font-medium text-slate-500">Midtrans</span>
            @endif
        </div>

        <div class="grid md:grid-cols-5">
            <!-- Tiket: detail pertandingan -->
            <div class="md:col-span-3 bg-[#0B241E] px-6 py-7 sm:px-8 text-white">
                <div class="text-sm font-medium text-emerald-200">Total yang dibayar</div>
                <div class="mt-1 text-3xl sm:text-4xl font-extrabold tracking-tight">
                    {{ \App\Support\Format::rupiah($pembayaran->jumlah) }}
                </div>
                <div class="mt-1 text-xs text-emerald-300">
                    Pembayaran {{ $labelJenis }} &middot; QRIS
                </div>

                <dl class="mt-6 space-y-3 border-t border-emerald-800/80 pt-5 text-sm">
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-emerald-300">Kode reservasi</dt>
                        <dd class="font-mono font-bold text-white">{{ $reservasi->kode_reservasi }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-emerald-300">Lapangan</dt>
                        <dd class="text-right font-semibold text-white">{{ $reservasi->lapangan->nama_lapangan }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-emerald-300">Jadwal main</dt>
                        <dd class="text-right font-semibold text-white">
                            {{ \App\Support\Format::tanggalHari($reservasi->tanggal_main) }}<br>
                            {{ \App\Support\Format::jam($reservasi->jam_mulai) }} – {{ \App\Support\Format::jam($reservasi->jam_selesai) }} WIB
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-4">
                        <dt class="text-emerald-300">Sisa tagihan</dt>
                        <dd class="text-right font-semibold text-white">
                            {{ \App\Support\Format::rupiah($reservasi->sisaTagihan()) }}
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Stub: kode QR -->
            <div class="md:col-span-2 border-t-2 border-dashed border-[#C9D8D1] md:border-l-2 md:border-t-0 md:border-[#DCE7E1] bg-white px-6 py-7 flex flex-col items-center text-center">
                <div class="rounded-xl border border-[#DCE7E1] bg-white p-3">
                    <svg viewBox="0 0 25 25" class="h-44 w-44 sm:h-48 sm:w-48" role="img" aria-label="Kode QR pembayaran {{ $reservasi->kode_reservasi }}" shape-rendering="crispEdges">
                        <rect width="25" height="25" fill="#ffffff"/>
                        <path d="{{ $d }}" fill="#0B241E"/>
                    </svg>
                </div>

                <div class="mt-4 text-xs font-medium text-slate-500">Order ID</div>
                <div class="font-mono text-xs font-bold text-slate-800 break-all">{{ $orderId }}</div>

                @if ($simulasi)
                    <form method="POST" action="{{ route('pelanggan.pembayaran.simulasi', $pembayaran) }}" class="mt-5 w-full">
                        @csrf
                        <x-btn-primary class="w-full" loadingText="Memproses pembayaran...">
                            Simulasikan Pembayaran Berhasil
                        </x-btn-primary>
                    </form>
                    <p class="mt-3 text-xs text-slate-500">
                        Mode simulasi dipakai karena kredensial Midtrans belum diisi. Kode QR di atas hanya contoh; tombol simulasi menandai pembayaran berhasil dan langsung mengonfirmasi reservasi.
                    </p>
                @else
                    @if ($pembayaran->midtrans_redirect_url)
                        <a href="{{ $pembayaran->midtrans_redirect_url }}" class="mt-5 inline-flex w-full items-center justify-center rounded-lg bg-[#0B241E] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#123A30]">
                            Buka Halaman Pembayaran Midtrans
                        </a>
                    @endif
                @endif
            </div>
        </div>
    </div>

    <div class="mt-5 rounded-xl border border-[#DCE7E1] bg-white p-4 text-xs text-slate-600 space-y-1.5">
        <p><strong class="text-slate-800">Pembayaran otomatis.</strong> Setelah QRIS berhasil dibayar, notifikasi Midtrans mengubah status reservasi menjadi Dikonfirmasi tanpa perlu verifikasi manual admin.</p>
        @if ($pembayaran->jenis === 'dp')
            <p>Sisa tagihan sebesar <strong class="text-slate-800">{{ \App\Support\Format::rupiah($reservasi->sisaTagihan()) }}</strong> dilunasi tunai di lokasi saat bermain.</p>
        @endif
    </div>
</div>
@endsection
