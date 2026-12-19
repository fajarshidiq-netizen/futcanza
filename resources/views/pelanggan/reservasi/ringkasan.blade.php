@extends('layouts.app')

@section('title', 'Ringkasan Reservasi | Futcanza')

@section('content')
<div class="mx-auto max-w-3xl px-4 sm:px-6 py-8">
    <div class="mb-4">
        <a href="{{ route('lapangan.jadwal', ['lapangan' => $lapangan->id_lapangan, 'tanggal' => $tanggalMain]) }}" class="text-sm font-medium text-emerald-700 hover:underline">
            &larr; Ubah Pilihan Jam
        </a>
    </div>

    <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6 sm:p-8 space-y-6">
        <div>
            <h1 class="font-display text-3xl font-bold leading-none text-[#0B241E] sm:text-4xl">Ringkasan pemesanan</h1>
            <p class="mt-1 text-sm text-slate-500">Periksa detail jadwal, pilih opsi pembayaran, lalu lanjutkan ke pembayaran QRIS.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-3 rounded-xl bg-[#F7FAF8] p-4 text-sm">
            <div>
                <div class="text-xs text-slate-500">Lapangan</div>
                <div class="font-bold text-[#0B241E]">{{ $lapangan->nama_lapangan }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Tanggal Main</div>
                <div class="font-bold text-[#0B241E]">{{ \App\Support\Format::tanggalHari($tanggalMain) }}</div>
            </div>
            <div>
                <div class="text-xs text-slate-500">Jam Bermain</div>
                <div class="font-bold text-[#0B241E]">{{ $jamMulai }} – {{ $jamSelesai }} WIB ({{ $lamaSewa }} jam)</div>
            </div>
        </div>

        <div>
            <h2 class="mb-3 font-display text-xl font-bold text-[#0B241E]">Rincian tarif per jam</h2>
            <div class="overflow-hidden rounded-xl border border-[#DCE7E1]">
                <table class="w-full text-sm">
                    <thead class="bg-[#F7FAF8] text-left text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Jam</th>
                            <th class="px-4 py-2.5">Kategori</th>
                            <th class="px-4 py-2.5 text-right">Tarif</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E9F0EC]">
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

        <form
            method="POST"
            action="{{ route('pelanggan.reservasi.store') }}"
            class="space-y-5"
            x-data="{ opsi: '{{ in_array(old('opsi_pembayaran', 'dp'), ['dp', 'lunas'], true) ? old('opsi_pembayaran', 'dp') : 'dp' }}' }"
        >
            @csrf
            <input type="hidden" name="id_lapangan" value="{{ $lapangan->id_lapangan }}">
            <input type="hidden" name="tanggal_main" value="{{ $tanggalMain }}">
            <input type="hidden" name="jam_mulai" value="{{ $jamMulai }}">
            <input type="hidden" name="lama_sewa" value="{{ $lamaSewa }}">

            <div>
                <h2 class="mb-3 font-display text-xl font-bold text-[#0B241E]">Pilih opsi pembayaran</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="cursor-pointer">
                        <input type="radio" name="opsi_pembayaran" value="dp" class="peer sr-only" x-model="opsi" @checked(old('opsi_pembayaran', 'dp') === 'dp')>
                        <div class="h-full rounded-xl border-2 border-[#DCE7E1] bg-white p-4 transition peer-checked:border-emerald-600 peer-checked:bg-emerald-50 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-300">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#0B241E]">Bayar DP</span>
                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-800">{{ $hitung['persentase_dp'] }}%</span>
                            </div>
                            <div class="mt-2 text-xl font-extrabold text-[#0B241E]">{{ \App\Support\Format::rupiah($hitung['nominal_dp']) }}</div>
                            <p class="mt-1.5 text-xs text-slate-600">Amankan slot dengan DP QRIS. Sisa {{ \App\Support\Format::rupiah((float) $hitung['total_biaya'] - (float) $hitung['nominal_dp']) }} dilunasi di lokasi.</p>
                        </div>
                    </label>

                    <label class="cursor-pointer">
                        <input type="radio" name="opsi_pembayaran" value="lunas" class="peer sr-only" x-model="opsi" @checked(old('opsi_pembayaran', 'dp') === 'lunas')>
                        <div class="h-full rounded-xl border-2 border-[#DCE7E1] bg-white p-4 transition peer-checked:border-emerald-600 peer-checked:bg-emerald-50 peer-focus-visible:ring-2 peer-focus-visible:ring-emerald-300">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#0B241E]">Bayar Lunas</span>
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">100%</span>
                            </div>
                            <div class="mt-2 text-xl font-extrabold text-[#0B241E]">{{ \App\Support\Format::rupiah($hitung['total_biaya']) }}</div>
                            <p class="mt-1.5 text-xs text-slate-600">Bayar penuh lewat QRIS. Tanpa sisa tagihan saat tiba di lapangan.</p>
                        </div>
                    </label>
                </div>
            </div>

            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 space-y-2 text-sm">
                <div class="flex justify-between text-slate-700">
                    <span>Total Biaya Sewa</span>
                    <span class="font-bold text-[#0B241E]">{{ \App\Support\Format::rupiah($hitung['total_biaya']) }}</span>
                </div>
                <div class="flex justify-between text-emerald-900 text-base font-extrabold pt-2 border-t border-emerald-200">
                    <span>Bayar Sekarang via QRIS</span>
                    <span x-text="opsi === 'lunas' ? '{{ \App\Support\Format::rupiah($hitung['total_biaya']) }}' : '{{ \App\Support\Format::rupiah($hitung['nominal_dp']) }}'"></span>
                </div>
                <div class="flex justify-between text-xs text-slate-600">
                    <span>Sisa Tagihan di Lokasi</span>
                    <span x-text="opsi === 'lunas' ? '{{ \App\Support\Format::rupiah(0) }}' : '{{ \App\Support\Format::rupiah((float) $hitung['total_biaya'] - (float) $hitung['nominal_dp']) }}'"></span>
                </div>
            </div>

            <p class="text-xs text-slate-500">
                Setelah menekan tombol di bawah, Anda diarahkan ke pembayaran QRIS. Reservasi otomatis dikonfirmasi begitu pembayaran berhasil.
            </p>

            <div class="flex flex-col sm:flex-row gap-3 justify-end">
                <x-btn-secondary href="{{ route('lapangan.jadwal', ['lapangan' => $lapangan->id_lapangan, 'tanggal' => $tanggalMain]) }}">
                    Batal
                </x-btn-secondary>
                <x-btn-primary loadingText="Menyiapkan pembayaran QRIS...">
                    Lanjut ke Pembayaran QRIS
                </x-btn-primary>
            </div>
        </form>
    </div>
</div>
@endsection
