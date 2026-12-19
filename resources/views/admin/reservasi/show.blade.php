@extends('layouts.admin')

@section('title', "Detail Reservasi {$reservasi->kode_reservasi} | Futcanza")
@section('header', "Kelola Reservasi {$reservasi->kode_reservasi}")

@section('content')
<div class="space-y-6">
    <div>
        <a href="{{ route('admin.reservasi.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Daftar Reservasi</a>
    </div>

    <div class="grid gap-6 lg:grid-cols-12 items-start">
        <!-- Info Reservasi & Rincian -->
        <div class="lg:col-span-7 space-y-6">
            <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="text-xs text-slate-500">Kode Reservasi</div>
                        <div class="font-mono text-2xl font-extrabold text-[#0B241E]">{{ $reservasi->kode_reservasi }}</div>
                    </div>
                    <x-status-badge :status="$reservasi->status_reservasi" ukuran="md" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2 rounded-xl bg-[#F7FAF8] p-4 text-sm">
                    <div>
                        <div class="text-xs text-slate-500">Pelanggan</div>
                        <div class="font-bold text-[#0B241E]">{{ $reservasi->pelanggan->nama_pelanggan }}</div>
                        <div class="text-xs text-slate-500">{{ $reservasi->pelanggan->nomor_telepon }}</div>
                        @if ($reservasi->pelanggan->jumlah_tidak_hadir > 0)
                            <div class="mt-1 inline-block rounded bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-700">
                                Tidak hadir: {{ $reservasi->pelanggan->jumlah_tidak_hadir }}x
                            </div>
                        @endif
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Lapangan &amp; Jadwal</div>
                        <div class="font-bold text-[#0B241E]">{{ $reservasi->lapangan->nama_lapangan }}</div>
                        <div class="text-xs text-slate-700">
                            {{ \App\Support\Format::tanggalHari($reservasi->tanggal_main) }}<br>
                            {{ \App\Support\Format::jam($reservasi->jam_mulai) }} – {{ \App\Support\Format::jam($reservasi->jam_selesai) }} WIB ({{ $reservasi->lama_sewa }} jam)
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Total Biaya / DP</div>
                        <div class="font-bold text-[#0B241E]">{{ \App\Support\Format::rupiah($reservasi->total_biaya) }}</div>
                        <div class="text-xs text-emerald-700 font-semibold">DP: {{ \App\Support\Format::rupiah($reservasi->nominal_dp) }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500">Opsi Pembayaran</div>
                        <div class="font-semibold text-slate-800">{{ $reservasi->opsi_pembayaran === 'lunas' ? 'Lunas' : 'DP' }}</div>
                        <div class="text-xs text-slate-500">Dibuat oleh: {{ $reservasi->pembuat->nama ?? '-' }}</div>
                        <div class="text-xs text-slate-500">{{ \App\Support\Format::tanggalWaktu($reservasi->waktu_dibuat) }}</div>
                    </div>
                </div>

                <div>
                    <h2 class="text-xs font-bold uppercase tracking-wide text-slate-500 mb-2">Rincian Tarif Per Jam</h2>
                    <div class="overflow-hidden rounded-xl border border-[#DCE7E1]">
                        <table class="w-full text-sm">
                            <thead class="bg-[#F7FAF8] text-left text-xs uppercase text-slate-500">
                                <tr>
                                    <th class="px-4 py-2">Jam</th>
                                    <th class="px-4 py-2">Kategori</th>
                                    <th class="px-4 py-2 text-right">Tarif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E9F0EC]">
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

                <div>
                    <h2 class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500">Pembayaran</h2>

                    <div class="mb-3 grid grid-cols-3 gap-2 text-center">
                        <div class="rounded-xl border border-[#DCE7E1] bg-[#F7FAF8] p-2.5">
                            <div class="text-[11px] font-semibold text-slate-500">Total Biaya</div>
                            <div class="text-sm font-extrabold text-[#0B241E]">{{ \App\Support\Format::rupiah($reservasi->total_biaya) }}</div>
                        </div>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-2.5">
                            <div class="text-[11px] font-semibold text-emerald-700">Dibayar</div>
                            <div class="text-sm font-extrabold text-emerald-900">{{ \App\Support\Format::rupiah($totalDibayar) }}</div>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-2.5">
                            <div class="text-[11px] font-semibold text-amber-700">Sisa Tagihan</div>
                            <div class="text-sm font-extrabold text-amber-900">{{ \App\Support\Format::rupiah($sisaTagihan) }}</div>
                        </div>
                    </div>

                    @if ($reservasi->pembayaran->isNotEmpty())
                        <div class="space-y-2">
                            @foreach ($reservasi->pembayaran as $pembayaran)
                                <div class="rounded-xl border border-[#DCE7E1] bg-white p-3 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        @php
                                            $labelJenis = ['dp' => 'DP', 'lunas' => 'Lunas', 'pelunasan' => 'Pelunasan'][$pembayaran->jenis] ?? strtoupper($pembayaran->jenis);
                                            $labelMetode = ['qris' => 'QRIS', 'tunai' => 'Tunai', 'transfer' => 'Transfer'][$pembayaran->metode] ?? ucfirst($pembayaran->metode);
                                        @endphp
                                        <span class="font-semibold text-[#0B241E]">{{ $labelJenis }} · {{ $labelMetode }}</span>
                                        <x-status-badge :status="$pembayaran->status_verifikasi" />
                                    </div>
                                    <div class="mt-1 flex items-center justify-between gap-2">
                                        <span class="font-bold text-slate-800">{{ \App\Support\Format::rupiah($pembayaran->jumlah) }}</span>
                                        <span class="text-slate-400">{{ \App\Support\Format::tanggalWaktu($pembayaran->waktu_bayar) }}</span>
                                    </div>
                                    @if ($pembayaran->metode === 'qris' && $pembayaran->midtrans_order_id)
                                        <div class="mt-1 font-mono text-[11px] text-slate-500">Order ID: {{ $pembayaran->midtrans_order_id }}</div>
                                    @elseif ($pembayaran->metode === 'tunai')
                                        <div class="mt-1 text-slate-500">Dicatat tunai oleh admin.</div>
                                    @endif
                                    @if ($pembayaran->status_verifikasi === 'ditolak' && $pembayaran->alasan_penolakan)
                                        <div class="mt-1 text-rose-700">Alasan: {{ $pembayaran->alasan_penolakan }}</div>
                                    @endif
                                    @if ($pembayaran->pemverifikasi)
                                        <div class="mt-1 text-slate-400">Diproses oleh {{ $pembayaran->pemverifikasi->nama }} · {{ \App\Support\Format::tanggalWaktu($pembayaran->waktu_verifikasi) }}</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-500">Belum ada pembayaran tercatat.</p>
                    @endif
                </div>
            </div>

            <!-- Pengajuan Pembatalan / Perubahan -->
            @if ($reservasi->pengajuanPerubahan->isNotEmpty())
                <div class="rounded-2xl border border-[#DCE7E1] bg-white p-5">
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="text-base font-bold text-[#0B241E]">Pengajuan Pelanggan</h2>
                        <a href="{{ route('admin.pengajuan.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Kelola semua</a>
                    </div>
                    <div class="space-y-2">
                        @foreach ($reservasi->pengajuanPerubahan as $pengajuan)
                            <div class="rounded-xl border border-[#DCE7E1] bg-[#F7FAF8] p-3 text-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-semibold text-[#0B241E]">{{ $pengajuan->jenis === 'pembatalan' ? 'Pembatalan' : 'Perubahan Jadwal' }}</span>
                                    <x-status-badge :status="$pengajuan->status" />
                                </div>
                                @if ($pengajuan->jenis === 'perubahan_jadwal')
                                    <div class="mt-1 text-xs text-slate-600">
                                        Baru: {{ \App\Support\Format::tanggalHari($pengajuan->tanggal_baru) }} · {{ \App\Support\Format::jam($pengajuan->jam_mulai_baru) }}–{{ \App\Support\Format::jam($pengajuan->jam_selesai_baru) }}
                                    </div>
                                @endif
                                <div class="mt-1 text-slate-700">Alasan: {{ $pengajuan->alasan }}</div>
                                <div class="mt-1 text-[11px] text-slate-400">Diajukan {{ \App\Support\Format::tanggalWaktu($pengajuan->waktu_pengajuan) }}</div>
                                @if ($pengajuan->status === 'menunggu')
                                    <div class="mt-2 flex gap-2">
                                        <form method="POST" action="{{ route('admin.pengajuan.setujui', $pengajuan) }}" data-confirm="Setujui pengajuan ini?">
                                            @csrf
                                            <x-btn-primary class="!px-3 !py-1.5 !text-xs" loadingText="Memproses...">Setujui</x-btn-primary>
                                        </form>
                                        <a href="{{ route('admin.pengajuan.index', ['status' => 'menunggu']) }}" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">Tolak / Detail</a>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Riwayat Status -->
            <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6">
                <h2 class="text-base font-bold text-[#0B241E] mb-4">Riwayat Transaksi</h2>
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
            @php
                $jenisTersedia = [];
                if ($reservasi->status_reservasi === 'menunggu_pembayaran') {
                    $jenisTersedia = ['dp' => 'DP', 'lunas' => 'Lunas'];
                } elseif (in_array($reservasi->status_reservasi, ['dikonfirmasi', 'selesai'], true) && $sisaTagihan > 0) {
                    $jenisTersedia = ['pelunasan' => 'Pelunasan'];
                }

                $jenisDefault = array_key_exists(old('jenis', ''), $jenisTersedia)
                    ? old('jenis')
                    : (array_key_first($jenisTersedia) ?? 'pelunasan');
                if ($jenisTersedia !== [] && old('jenis', '') === '' && $reservasi->status_reservasi === 'menunggu_pembayaran' && $reservasi->opsi_pembayaran === 'lunas') {
                    $jenisDefault = 'lunas';
                }

                $jumlahDefault = match ($jenisDefault) {
                    'dp' => (float) $reservasi->nominal_dp,
                    'lunas' => (float) $reservasi->total_biaya,
                    default => $sisaTagihan,
                };
            @endphp

            @if ($reservasi->status_reservasi === 'menunggu_verifikasi')
                <div class="rounded-2xl border border-orange-200 bg-orange-50 p-5 space-y-2">
                    <h2 class="text-base font-bold text-orange-900">Menunggu Verifikasi Admin</h2>
                    <p class="text-sm text-orange-800">Reservasi lama ini menunggu tindakan admin. Konfirmasi melalui panel Tindakan Status di bawah bila pembayaran sudah diterima.</p>
                </div>
            @elseif ($jenisTersedia !== [])
                <div class="rounded-2xl border border-[#DCE7E1] bg-white p-5 space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-[#0B241E]">Catat Pembayaran Tunai</h2>
                        <p class="mt-1 text-xs text-slate-500">Pembayaran tunai di lokasi dicatat admin tanpa unggah bukti. DP/lunas langsung mengonfirmasi reservasi.</p>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('admin.reservasi.pembayaran', $reservasi) }}"
                        class="space-y-3"
                        x-data="{
                            jenis: '{{ $jenisDefault }}',
                            nominalDp: {{ (int) $reservasi->nominal_dp }},
                            total: {{ (int) $reservasi->total_biaya }},
                            sisa: {{ (int) $sisaTagihan }},
                            jumlah: {{ (int) old('jumlah', (int) $jumlahDefault) }},
                            gantiJenis() {
                                if (this.jenis === 'lunas') this.jumlah = this.total;
                                else if (this.jenis === 'dp') this.jumlah = this.nominalDp;
                                else this.jumlah = this.sisa;
                            }
                        }"
                    >
                        @csrf
                        <input type="hidden" name="metode" value="tunai">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="jenis_pembayaran" class="block text-xs font-semibold text-slate-500">Jenis Pembayaran</label>
                                <select id="jenis_pembayaran" name="jenis" x-model="jenis" @change="gantiJenis()" class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                                    @foreach ($jenisTersedia as $kode => $label)
                                        <option value="{{ $kode }}" @selected($jenisDefault === $kode)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-500">Metode</label>
                                <div class="mt-1 rounded-lg border border-[#DCE7E1] bg-[#F7FAF8] px-3 py-2 text-sm font-semibold text-slate-700">Tunai</div>
                            </div>
                        </div>
                        <div>
                            <label for="jumlah_pembayaran" class="block text-xs font-semibold text-slate-500">Jumlah (Rp)</label>
                            <input id="jumlah_pembayaran" name="jumlah" type="number" min="1" step="500" x-model.number="jumlah" value="{{ old('jumlah', (int) $jumlahDefault) }}" required class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                            <p class="mt-1 text-[11px] text-slate-500">
                                @if ($reservasi->status_reservasi === 'menunggu_pembayaran')
                                    DP: {{ \App\Support\Format::rupiah($reservasi->nominal_dp) }} · Lunas: {{ \App\Support\Format::rupiah($reservasi->total_biaya) }}
                                @else
                                    Sisa tagihan: {{ \App\Support\Format::rupiah($sisaTagihan) }}
                                @endif
                            </p>
                        </div>
                        <div>
                            <label for="catatan_pembayaran" class="block text-xs font-semibold text-slate-500">Catatan (opsional)</label>
                            <input id="catatan_pembayaran" name="catatan" type="text" value="{{ old('catatan') }}" placeholder="Contoh: dibayar tunai di kasir" class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                        </div>
                        <x-btn-primary class="w-full" loadingText="Menyimpan...">Catat Pembayaran Tunai</x-btn-primary>
                    </form>
                </div>
            @endif

            @if (in_array($reservasi->status_reservasi, \App\Models\Reservasi::STATUS_AKTIF, true))
                <!-- Aksi Status -->
                <div class="rounded-2xl border border-[#DCE7E1] bg-white p-5 space-y-4">
                    <h2 class="text-base font-bold text-[#0B241E]">Tindakan Status</h2>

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

                    <hr class="border-[#DCE7E1]">

                    <form method="POST" action="{{ route('admin.reservasi.tandai', $reservasi) }}" data-confirm="Yakin ingin membatalkan reservasi ini?" class="space-y-3">
                        @csrf
                        <input type="hidden" name="status_baru" value="dibatalkan">
                        <div>
                            <label for="alasan_batal" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Batalkan Reservasi</label>
                            <input id="alasan_batal" name="alasan" type="text" required placeholder="Alasan pembatalan wajib diisi..." class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                        </div>
                        <x-btn-danger class="w-full" loadingText="Membatalkan...">
                            Batalkan Reservasi
                        </x-btn-danger>
                    </form>
                </div>

                <!-- Form Ubah Jadwal -->
                <div class="rounded-2xl border border-[#DCE7E1] bg-white p-5 space-y-4">
                    <h2 class="text-base font-bold text-[#0B241E]">Ubah Jadwal Reservasi</h2>
                    <form method="POST" action="{{ route('admin.reservasi.jadwal', $reservasi) }}" class="space-y-3">
                        @csrf
                        <div>
                            <label for="ubah_lapangan" class="block text-xs font-semibold text-slate-500">Lapangan</label>
                            <select id="ubah_lapangan" name="id_lapangan" class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                                @foreach ($daftarLapangan as $lap)
                                    <option value="{{ $lap->id_lapangan }}" @selected(old('id_lapangan', $reservasi->id_lapangan) == $lap->id_lapangan)>{{ $lap->nama_lapangan }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="ubah_tanggal" class="block text-xs font-semibold text-slate-500">Tanggal Baru</label>
                                <input id="ubah_tanggal" name="tanggal_main" type="date" min="{{ now()->toDateString() }}" value="{{ old('tanggal_main', $reservasi->tanggal_main->toDateString()) }}" required class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                            </div>
                            <div>
                                <label for="ubah_jam" class="block text-xs font-semibold text-slate-500">Jam Mulai Baru</label>
                                <select id="ubah_jam" name="jam_mulai" class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                                    @for ($jam = 8; $jam <= 22; $jam++)
                                        @php $jamStr = sprintf('%02d:00', $jam); @endphp
                                        <option value="{{ $jamStr }}" @selected(old('jam_mulai', \App\Support\Format::jam($reservasi->jam_mulai)) === $jamStr)>{{ $jamStr }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>
                        <div>
                            <label for="ubah_lama" class="block text-xs font-semibold text-slate-500">Lama Sewa (Jam)</label>
                            <input id="ubah_lama" name="lama_sewa" type="number" min="1" max="15" value="{{ old('lama_sewa', $reservasi->lama_sewa) }}" required class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="ubah_alasan" class="block text-xs font-semibold text-slate-500">Alasan Perubahan Jadwal</label>
                            <input id="ubah_alasan" name="alasan" type="text" required placeholder="Contoh: Permintaan pelanggan via WA" class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                        </div>
                        <x-btn-primary class="w-full" loadingText="Memeriksa bentrok & menyimpan...">
                            Simpan Jadwal Baru
                        </x-btn-primary>
                    </form>
                </div>
            @else
                <div class="rounded-2xl border border-[#DCE7E1] bg-white p-5 text-sm text-slate-600">
                    Reservasi ini sudah berstatus <strong>{{ $reservasi->labelStatus() }}</strong> sehingga tidak ada tindakan lanjutan.
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
