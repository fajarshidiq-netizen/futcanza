@extends('layouts.admin')

@section('title', "Pelanggan {$pelanggan->nama_pelanggan} | Futcanza")
@section('header', 'Detail Pelanggan & Riwayat Sewa')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.pelanggan.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Data Pelanggan</a>
        <div class="flex gap-2">
            <a href="{{ route('admin.pelanggan.edit', $pelanggan) }}" class="rounded-lg border border-[#C9D8D1] bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-[#F7FAF8]">Ubah Data</a>
            <form method="POST" action="{{ route('admin.pelanggan.terapkan-ambang', $pelanggan) }}" data-confirm="Terapkan ambang {{ $ambang }} kali tidak hadir pada pelanggan ini?">
                @csrf
                @method('PATCH')
                <button type="submit" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-800 hover:bg-amber-100">Terapkan Ambang</button>
            </form>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-12 items-start">
        <div class="lg:col-span-4 rounded-2xl border border-[#DCE7E1] bg-white p-5 space-y-3">
            <h2 class="text-base font-bold text-[#0B241E]">{{ $pelanggan->nama_pelanggan }}</h2>
            <div class="text-sm text-slate-600">{{ $pelanggan->nomor_telepon }}</div>
            @if ($pelanggan->pengguna)
                <div class="text-sm text-slate-600">{{ $pelanggan->pengguna->email }}</div>
                <div class="text-xs text-slate-400">Akun terdaftar sejak {{ \App\Support\Format::tanggal($pelanggan->pengguna->dibuat_pada) }}</div>
            @else
                <div class="inline-block rounded-full bg-[#EDF1EF] px-2.5 py-0.5 text-xs font-semibold text-slate-600">Walk-in / Telepon (tanpa akun)</div>
            @endif

            <div class="grid grid-cols-2 gap-3 pt-2 text-center">
                <div class="rounded-xl bg-rose-50 border border-rose-200 p-3">
                    <div class="text-xs font-semibold text-rose-700">Tidak Hadir</div>
                    <div class="text-2xl font-extrabold text-rose-900">{{ $pelanggan->jumlah_tidak_hadir }}x</div>
                </div>
                <div class="rounded-xl bg-[#F7FAF8] border border-[#DCE7E1] p-3">
                    <div class="text-xs font-semibold text-slate-600">Ambang</div>
                    <div class="text-2xl font-extrabold text-[#0B241E]">{{ $ambang }}x</div>
                </div>
            </div>

            @if ($pelanggan->sering_tidak_hadir)
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm font-semibold text-rose-800">Ditandai sering tidak hadir.</div>
            @else
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">Tidak ditandai sering tidak hadir.</div>
            @endif

            @if ($pelanggan->catatan)
                <div class="rounded-xl border border-[#DCE7E1] bg-[#F7FAF8] p-3 text-sm text-slate-700">
                    <div class="text-xs font-semibold text-slate-500 mb-1">Catatan</div>
                    {{ $pelanggan->catatan }}
                </div>
            @endif
        </div>

        <div class="lg:col-span-8 rounded-2xl border border-[#DCE7E1] bg-white">
            <div class="border-b border-[#DCE7E1] px-5 py-4">
                <h2 class="text-base font-bold text-[#0B241E]">Riwayat Reservasi</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#F7FAF8] text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Kode / Tanggal</th>
                            <th class="px-4 py-3">Lapangan &amp; Jam</th>
                            <th class="px-4 py-3 text-right">Total / Dibayar</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E9F0EC]">
                        @forelse ($riwayatReservasi as $reservasi)
                            <tr class="hover:bg-[#F7FAF8]/70">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.reservasi.show', $reservasi) }}" class="font-mono text-xs font-bold text-emerald-700 hover:underline">{{ $reservasi->kode_reservasi }}</a>
                                    <div class="text-xs text-slate-500">{{ \App\Support\Format::tanggal($reservasi->tanggal_main) }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-800">{{ $reservasi->lapangan?->nama_lapangan }}</div>
                                    <div class="text-xs text-slate-500">{{ \App\Support\Format::jam($reservasi->jam_mulai) }}–{{ \App\Support\Format::jam($reservasi->jam_selesai) }}</div>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="font-semibold text-[#0B241E]">{{ \App\Support\Format::rupiah($reservasi->total_biaya) }}</div>
                                    <div class="text-xs text-emerald-700">{{ \App\Support\Format::rupiah($reservasi->totalPembayaranDisetujui()) }}</div>
                                </td>
                                <td class="px-4 py-3"><x-status-badge :status="$reservasi->status_reservasi" /></td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.reservasi.show', $reservasi) }}" class="rounded-lg border border-[#C9D8D1] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-[#F7FAF8]">Kelola</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-10 text-center text-slate-500">Belum ada riwayat reservasi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#DCE7E1] px-4 py-3">{{ $riwayatReservasi->links() }}</div>
        </div>
    </div>
</div>
@endsection
