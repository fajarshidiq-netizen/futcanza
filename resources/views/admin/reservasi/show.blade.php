@extends('layouts.admin')

@section('title', "Detail Reservasi {$reservasi->kode_reservasi} — Futcanza")
@section('header', "Kelola Reservasi {$reservasi->kode_reservasi}")

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('admin.reservasi.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Daftar Reservasi</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-12 items-start">
        <!-- Info Reservasi & Rincian -->
        <div class="lg:col-span-7 space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="text-xs text-slate-500">Kode Reservasi</div>
                        <div class="font-mono text-2xl font-extrabold text-slate-900">{{ $reservasi->kode_reservasi }}</div>
                    </div>
                    <x-status-badge :status="$reservasi->status_reservasi" ukuran="md" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2 rounded-xl bg-slate-50 p-4 text-sm">
                    <div>
                        <div class="text-xs text-slate-500">Pelanggan</div>
                        <div class="font-bold text-slate-900">{{ $reservasi->pelanggan->nama_pelanggan }}</div>
                        <div class="text-xs text-slate-500">{{ $reservasi->pelanggan->nomor_telepon }}</div>
                        @if ($reservasi->pelanggan->jumlah_tidak_hadir > 0)
                            <div class="mt-1 inline-block rounded bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-700">
                                Tidak hadir: {{ $reservasi->pelanggan->jumlah_tidak_hadir }}x
                            </div>
                        @endif
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Lapangan &amp; Jadwal</div>
                        <div class="font-bold text-slate-900">{{ $reservasi->lapangan->nama_lapangan }}</div>
                        <div class="text-xs text-slate-700">
                            {{ \App\Support\Format::tanggalHari($reservasi->tanggal_main) }}<br>
                            {{ \App\Support\Format::jam($reservasi->jam_mulai) }} – {{ \App\Support\Format::jam($reservasi->jam_selesai) }} WIB ({{ $reservasi->lama_sewa }} jam)
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Total Biaya / DP</div>
                        <div class="font-bold text-slate-900">{{ \App\Support\Format::rupiah($reservasi->total_biaya) }}</div>
                        <div class="text-xs text-emerald-700 font-semibold">DP: {{ \App\Support\Format::rupiah($reservasi->nominal_dp) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Batas Waktu Bayar</div>
                        <div class="font-semibold text-slate-800">{{ \App\Support\Format::tanggalWaktu($reservasi->batas_waktu_bayar) }}</div>
                        <div class="text-xs text-slate-500">Dibuat oleh: {{ $reservasi->pembuat->nama ?? '-' }}</div>
                    </div>
                </div>

                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-500 mb-2">Rincian Tarif Per Jam</h2>
                    <div class="overflow-hidden rounded-xl border border-slate-200">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-2">Jam</th>
                                    <th class="px-4 py-2">Kategori</th>
                                    <th class="px-4 py-2 text-right">Tarif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                @foreach ($reservasi->rincian as $item)
                                    <tr>
                                        <td class="px-4 py-2 font-medium">{{ \App\Support\Format::jam($item->jam_mulai) }}</td>
                                        <td class="px-4 py-2">{{ ucfirst($item->kategori_jam) }}</td>
                                        <td class="px-4 py-2 text-right font-semibold">{{ \App\Support\Format::rupiah($item->tarif_diterapkan) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Riwayat Status -->
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-bold text-slate-900 mb-4">Riwayat Transaksi</h2>
                <ol class="space-y-3">
                    @foreach ($reservasi->riwayatTransaksi as $riwayat)
                        <li class="border-l-2 border-emerald-500 pl-4 text-sm">
                            <div class="flex items-center gap-2">
                                <x-status-badge :status="$riwayat->status_sesudah" />
                                <span class="text-xs text-slate-400">{{ \App\Support\Format::tanggalWaktu($riwayat->waktu_perubahan) }}</span>
                            </div>
                            @if ($riwayat->keterangan)
                                <p class="mt-1 text-slate-700">{{ $riwayat->keterangan }}</p>
                            @endif
                            <p class="text-xs text-slate-400">Oleh: {{ $riwayat->pengguna ? $riwayat->pengguna->nama : 'Sistem Otomatis' }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        <!-- Panel Aksi Admin -->
        <div class="lg:col-span-5 space-y-6">
            @if (in_array($reservasi->status_reservasi, \App\Models\Reservasi::STATUS_AKTIF, true))
                <!-- Aksi Status -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                    <h2 class="text-base font-bold text-slate-900">Tindakan Status</h2>

                    @if (in_array($reservasi->status_reservasi, ['menunggu_pembayaran', 'menunggu_verifikasi'], true))
                        <form method="POST" action="{{ route('admin.reservasi.tandai', $reservasi) }}">
                            @csrf
                            <input type="hidden" name="status_baru" value="dikonfirmasi">
                            <x-btn-primary class="w-full" loadingText="Mengonfirmasi...">
                                Konfirmasi Reservasi
                            </x-btn-primary>
                        </form>
                    @endif

                    @if ($reservasi->status_reservasi === 'dikonfirmasi')
                        <div class="grid grid-cols-2 gap-3">
                            <form method="POST" action="{{ route('admin.reservasi.tandai', $reservasi) }}" data-confirm="Tandai reservasi ini sebagai Selesai?">
                                @csrf
                                <input type="hidden" name="status_baru" value="selesai">
                                <x-btn-primary class="w-full" loadingText="Memproses...">
                                    Tandai Selesai
                                </x-btn-primary>
                            </form>

                            <form method="POST" action="{{ route('admin.reservasi.tandai', $reservasi) }}" data-confirm="Tandai pelanggan Tidak Hadir? Jumlah ketidakhadiran pelanggan akan bertambah 1.">
                                @csrf
                                <input type="hidden" name="status_baru" value="tidak_hadir">
                                <x-btn-danger class="w-full" loadingText="Memproses...">
                                    Tidak Hadir
                                </x-btn-danger>
                            </form>
                        </div>
                    @endif

                    <hr class="border-slate-200">

                    <form method="POST" action="{{ route('admin.reservasi.tandai', $reservasi) }}" data-confirm="Yakin ingin membatalkan reservasi ini?" class="space-y-3">
                        @csrf
                        <input type="hidden" name="status_baru" value="dibatalkan">
                        <div>
                            <label for="alasan_batal" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Batalkan Reservasi</label>
                            <input id="alasan_batal" name="alasan" type="text" required placeholder="Alasan pembatalan wajib diisi..." class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <x-btn-danger class="w-full" loadingText="Membatalkan...">
                            Batalkan Reservasi
                        </x-btn-danger>
                    </form>
                </div>

                <!-- Form Ubah Jadwal -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
                    <h2 class="text-base font-bold text-slate-900">Ubah Jadwal Reservasi</h2>
                    <form method="POST" action="{{ route('admin.reservasi.jadwal', $reservasi) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="ubah_lapangan" class="block text-xs font-semibold text-slate-500">Lapangan</label>
                            <select id="ubah_lapangan" name="id_lapangan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($daftarLapangan as $lap)
                                    <option value="{{ $lap->id_lapangan }}" @selected(old('id_lapangan', $reservasi->id_lapangan) == $lap->id_lapangan)>{{ $lap->nama_lapangan }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="ubah_tanggal" class="block text-xs font-semibold text-slate-500">Tanggal Baru</label>
                                <input id="ubah_tanggal" name="tanggal_main" type="date" min="{{ now()->toDateString() }}" value="{{ old('tanggal_main', $reservasi->tanggal_main->toDateString()) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="ubah_jam" class="block text-xs font-semibold text-slate-500">Jam Mulai Baru</label>
                                <select id="ubah_jam" name="jam_mulai" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    @for ($jam = 8; $jam <= 22; $jam++)
                                        @php $jamStr = sprintf('%02d:00', $jam); @endphp
                                        <option value="{{ $jamStr }}" @selected(old('jam_mulai', \App\Support\Format::jam($reservasi->jam_mulai)) === $jamStr)>{{ $jamStr }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="ubah_lama" class="block text-xs font-semibold text-slate-500">Lama Sewa (Jam)</label>
                            <input id="ubah_lama" name="lama_sewa" type="number" min="1" max="15" value="{{ old('lama_sewa', $reservasi->lama_sewa) }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="ubah_alasan" class="block text-xs font-semibold text-slate-500">Alasan Perubahan Jadwal</label>
                            <input id="ubah_alasan" name="alasan" type="text" required placeholder="Contoh: Permintaan pelanggan via WA" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <x-btn-primary class="w-full" loadingText="Memeriksa bentrok & menyimpan...">
                            Simpan Jadwal Baru
                        </x-btn-primary>
                    </form>
                </div>
            @else
                <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600 shadow-sm">
                    Reservasi ini sudah berstatus <strong>{{ $reservasi->labelStatus() }}</strong> sehingga tidak ada tindakan lanjutan.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
