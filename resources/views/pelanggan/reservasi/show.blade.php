@extends('layouts.app')

@section('title', "Detail Reservasi {$reservasi->kode_reservasi} | Futcanza")

@section('content')
@php
    $opsiPembayaran = $reservasi->opsi_pembayaran ?: 'dp';
    $totalDibayar = $reservasi->totalPembayaranDisetujui();
    $sisaTagihan = $reservasi->sisaTagihan();
    $nominalSekarang = $opsiPembayaran === 'lunas'
        ? (float) $reservasi->total_biaya
        : (float) $reservasi->nominal_dp;
    $labelJenis = [
        'dp' => 'DP',
        'lunas' => 'Lunas',
        'pelunasan' => 'Pelunasan',
    ];
    $labelMetode = [
        'qris' => 'QRIS',
        'tunai' => 'Tunai',
        'transfer' => 'Transfer',
    ];
@endphp

<div class="mx-auto max-w-5xl px-4 sm:px-6 py-8">
    <div class="mb-4 flex items-center justify-between gap-2">
        <a href="{{ route('pelanggan.reservasi.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Daftar Reservasi</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-12">
        <!-- Informasi Utama -->
        <div class="lg:col-span-7 space-y-6">
            <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6 space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Kode Reservasi</div>
                        <h1 class="font-mono text-2xl font-extrabold text-[#0B241E]">{{ $reservasi->kode_reservasi }}</h1>
                    </div>
                    <x-status-badge :status="$reservasi->status_reservasi" ukuran="md" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2 rounded-xl bg-[#F7FAF8] p-4 text-sm">
                    <div>
                        <div class="text-xs text-slate-500">Lapangan</div>
                        <div class="font-bold text-[#0B241E]">{{ $reservasi->lapangan->nama_lapangan }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Tanggal Main</div>
                        <div class="font-bold text-[#0B241E]">{{ \App\Support\Format::tanggalHari($reservasi->tanggal_main) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Jam Bermain</div>
                        <div class="font-bold text-[#0B241E]">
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
                    <h2 class="mb-3 font-display text-xl font-bold text-[#0B241E]">Rincian tarif per jam</h2>
                    <div class="overflow-hidden rounded-xl border border-[#DCE7E1]">
                        <table class="w-full text-sm">
                            <thead class="bg-[#F7FAF8] text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5">Jam Mulai</th>
                                    <th class="px-4 py-2.5">Kategori</th>
                                    <th class="px-4 py-2.5 text-right">Tarif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E9F0EC]">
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

            <!-- Pengajuan Pembatalan / Perubahan Jadwal (FTC-006) -->
            <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6 space-y-4">
                <div>
                    <h2 class="font-display text-xl font-bold text-[#0B241E]">Pembatalan &amp; perubahan jadwal</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Pengajuan hanya dapat dilakukan minimal <strong>{{ $batasAjukanJam }} jam</strong> sebelum jadwal main. Pengajuan akan diproses admin.
                    </p>
                </div>

                @if ($reservasi->pengajuanPerubahan->isNotEmpty())
                    <div class="space-y-3">
                        @foreach ($reservasi->pengajuanPerubahan as $pengajuan)
                            <div class="rounded-xl border border-[#DCE7E1] bg-[#F7FAF8] p-3 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="font-semibold text-[#0B241E]">
                                        {{ $pengajuan->jenis === 'pembatalan' ? 'Pengajuan Pembatalan' : 'Pengajuan Perubahan Jadwal' }}
                                    </div>
                                    <x-status-badge :status="$pengajuan->status" />
                                </div>
                                @if ($pengajuan->jenis === 'perubahan_jadwal')
                                    <div class="mt-1 text-xs text-slate-600">
                                        Jadwal baru: {{ \App\Support\Format::tanggalHari($pengajuan->tanggal_baru) }}
                                        &middot; {{ \App\Support\Format::jam($pengajuan->jam_mulai_baru) }}–{{ \App\Support\Format::jam($pengajuan->jam_selesai_baru) }}
                                    </div>
                                @endif
                                <div class="mt-1 text-slate-700">Alasan: {{ $pengajuan->alasan }}</div>
                                <div class="mt-1 text-[11px] text-slate-400">
                                    Diajukan {{ \App\Support\Format::tanggalWaktu($pengajuan->waktu_pengajuan) }}
                                    @if ($pengajuan->pemroses)
                                        &middot; Diproses oleh {{ $pengajuan->pemroses->nama }} pada {{ \App\Support\Format::tanggalWaktu($pengajuan->waktu_diproses) }}
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($bisaAjukanPerubahan)
                    <form
                        method="POST"
                        action="{{ route('pelanggan.reservasi.pengajuan', $reservasi) }}"
                        class="space-y-3 rounded-xl border border-[#CDE7DC] bg-[#F3FAF6] p-4"
                        x-data="{ jenis: '{{ in_array(old('jenis', 'pembatalan'), ['pembatalan', 'perubahan_jadwal'], true) ? old('jenis', 'pembatalan') : 'pembatalan' }}' }"
                    >
                        @csrf
                        <div>
                            <label for="jenis" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Jenis Pengajuan</label>
                            <select id="jenis" name="jenis" x-model="jenis" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                                <option value="pembatalan">Pembatalan Reservasi</option>
                                <option value="perubahan_jadwal">Perubahan Jadwal</option>
                            </select>
                        </div>

                        <div x-show="jenis === 'perubahan_jadwal'" x-cloak class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="tanggal_baru" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal Baru</label>
                                <input id="tanggal_baru" name="tanggal_baru" type="date" min="{{ now()->toDateString() }}" value="{{ old('tanggal_baru') }}" class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="jam_mulai_baru" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Jam Mulai Baru</label>
                                <input id="jam_mulai_baru" name="jam_mulai_baru" type="time" value="{{ old('jam_mulai_baru') }}" class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                            </div>
                            <p class="sm:col-span-2 text-xs text-slate-500">Durasi sewa tetap {{ $reservasi->lama_sewa }} jam. Sistem akan memeriksa jam operasional dan bentrok jadwal.</p>
                        </div>

                        <div>
                            <label for="alasan" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Alasan</label>
                            <textarea id="alasan" name="alasan" rows="3" required placeholder="Jelaskan alasan pembatalan/perubahan..." class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">{{ old('alasan') }}</textarea>
                        </div>

                        <x-btn-primary loadingText="Mengirim pengajuan...">Kirim Pengajuan</x-btn-primary>
                    </form>
                @else
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                        {{ $alasanTidakBisaAjukan }}
                    </div>
                @endif
            </div>

            <!-- Riwayat Status -->
            <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6">
                <h2 class="mb-4 font-display text-xl font-bold text-[#0B241E]">Riwayat status reservasi</h2>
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

        <!-- Informasi Pembayaran QRIS -->
        <div class="lg:col-span-5 space-y-6">
            <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6 space-y-5">
                <h2 class="font-display text-xl font-bold text-[#0B241E]">Informasi pembayaran</h2>

                <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-4 space-y-2 text-sm">
                    <div class="flex justify-between text-slate-700">
                        <span>Total Biaya</span>
                        <span class="font-bold text-[#0B241E]">{{ \App\Support\Format::rupiah($reservasi->total_biaya) }}</span>
                    </div>
                    <div class="flex justify-between text-slate-700">
                        <span>Opsi Pembayaran</span>
                        <span class="font-semibold text-[#0B241E]">{{ $opsiPembayaran === 'lunas' ? 'Lunas' : 'DP (' . \App\Support\Format::rupiah($reservasi->nominal_dp) . ')' }}</span>
                    </div>
                    <div class="flex justify-between text-emerald-900 text-base font-extrabold pt-2 border-t border-emerald-200">
                        <span>Sudah Dibayar</span>
                        <span>{{ \App\Support\Format::rupiah($totalDibayar) }}</span>
                    </div>
                    <div class="flex justify-between text-xs text-slate-600">
                        <span>Sisa Tagihan</span>
                        <span class="font-semibold">{{ \App\Support\Format::rupiah($sisaTagihan) }}</span>
                    </div>
                </div>

                @if ($reservasi->status_reservasi === 'menunggu_pembayaran')
                    @if ($pembayaranMenunggu)
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 space-y-3">
                            <div>
                                <div class="text-xs font-semibold uppercase tracking-wide text-amber-800">Menunggu Pembayaran QRIS</div>
                                <div class="mt-1 text-xl font-extrabold text-amber-950">{{ \App\Support\Format::rupiah($pembayaranMenunggu->jumlah) }}</div>
                                <div class="mt-1 text-xs text-amber-800">
                                    Selesaikan pembayaran {{ $labelJenis[$pembayaranMenunggu->jenis] ?? strtoupper($pembayaranMenunggu->jenis) }} melalui QRIS. Status reservasi otomatis menjadi Dikonfirmasi setelah pembayaran berhasil.
                                </div>
                            </div>
                            <a href="{{ route('pelanggan.pembayaran.qris', $pembayaranMenunggu) }}"
                               class="inline-flex w-full items-center justify-center rounded-lg bg-[#0B241E] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#123A30]">
                                Lanjutkan Pembayaran QRIS
                            </a>
                        </div>
                    @else
                        @if ($qrisTerakhirDitolak)
                            <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800">
                                <strong>Pembayaran QRIS sebelumnya tidak berhasil.</strong><br>
                                @if ($qrisTerakhirDitolak->alasan_penolakan)
                                    Alasan: {{ $qrisTerakhirDitolak->alasan_penolakan }}<br>
                                @endif
                                Silakan buat kode QRIS baru untuk menyelesaikan pembayaran.
                            </div>
                        @endif
                        <form method="POST" action="{{ route('pelanggan.reservasi.bayar', $reservasi) }}">
                            @csrf
                            <input type="hidden" name="opsi_pembayaran" value="{{ $opsiPembayaran }}">
                            <x-btn-primary class="w-full" loadingText="Menyiapkan QRIS...">
                                {{ $qrisTerakhirDitolak ? 'Buat Ulang Kode QRIS' : 'Buat Kode QRIS' }}
                            </x-btn-primary>
                        </form>
                        <p class="text-xs text-slate-500">
                            Nominal yang dibayarkan sekarang: <strong>{{ \App\Support\Format::rupiah($nominalSekarang) }}</strong>.
                        </p>
                    @endif
                @elseif ($reservasi->status_reservasi === 'menunggu_verifikasi')
                    <div class="rounded-xl border border-orange-200 bg-orange-50 p-3.5 text-sm text-orange-800">
                        Reservasi lama ini masih menunggu verifikasi admin.
                    </div>
                @elseif ($reservasi->status_reservasi === 'dikonfirmasi' || $reservasi->status_reservasi === 'selesai')
                    @if ($sisaTagihan > 0)
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-sm text-emerald-800">
                            Pembayaran <strong>{{ $opsiPembayaran === 'lunas' ? 'lunas' : 'DP' }}</strong> berhasil. Sisa tagihan
                            <strong>{{ \App\Support\Format::rupiah($sisaTagihan) }}</strong> dilunasi tunai di lokasi saat bermain.
                        </div>
                    @else
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-sm text-emerald-800">
                            Reservasi ini sudah lunas. Tunjukkan kode reservasi saat datang ke Telaga Futsal.
                        </div>
                    @endif
                @endif

                @if ($reservasi->pembayaran->isNotEmpty())
                    <div>
                        <h3 class="mb-2 text-xs font-semibold text-slate-500">Riwayat pembayaran</h3>
                        <div class="space-y-2">
                            @foreach ($reservasi->pembayaran as $pembayaran)
                                <div class="rounded-xl border border-[#DCE7E1] bg-white p-3 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-[#0B241E]">{{ $labelJenis[$pembayaran->jenis] ?? strtoupper($pembayaran->jenis) }} &middot; {{ $labelMetode[$pembayaran->metode] ?? ucfirst($pembayaran->metode) }}</span>
                                        <x-status-badge :status="$pembayaran->status_verifikasi" />
                                    </div>
                                    <div class="mt-1 flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-800">{{ \App\Support\Format::rupiah($pembayaran->jumlah) }}</span>
                                        <span class="text-slate-400">{{ \App\Support\Format::tanggalWaktu($pembayaran->waktu_bayar) }}</span>
                                    </div>
                                    @if ($pembayaran->status_verifikasi === 'ditolak' && $pembayaran->alasan_penolakan)
                                        <div class="mt-1 text-rose-700">Alasan: {{ $pembayaran->alasan_penolakan }}</div>
                                    @elseif ($pembayaran->metode === 'tunai')
                                        <div class="mt-1 text-slate-500">Dicatat tunai oleh admin.</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
