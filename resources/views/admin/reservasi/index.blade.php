@extends('layouts.admin')

@section('title', 'Kelola Reservasi | Futcanza')
@section('header', 'Daftar Reservasi')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-slate-600">Pantau seluruh reservasi pelanggan, buat reservasi manual telepon/datang langsung, atau ubah status/jadwal.</p>
        <a href="{{ route('admin.reservasi.create') }}" class="inline-flex items-center justify-center rounded-xl bg-[#0B241E] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#123A30] shrink-0">
            + Buat Reservasi Manual
        </a>
    </div>

    <form method="GET" action="{{ route('admin.reservasi.index') }}" class="rounded-2xl border border-[#DCE7E1] bg-white p-4">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 items-end">
            <div>
                <label for="cari" class="block text-xs font-semibold text-slate-500">Kode / Nama / Telepon</label>
                <input id="cari" name="cari" type="text" value="{{ $cari }}" placeholder="FTC-... atau nama" class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
            </div>
            <div>
                <label for="tanggal" class="block text-xs font-semibold text-slate-500">Tanggal Main</label>
                <input id="tanggal" name="tanggal" type="date" value="{{ $tanggal }}" class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
            </div>
            <div>
                <label for="id_lapangan" class="block text-xs font-semibold text-slate-500">Lapangan</label>
                <select id="id_lapangan" name="id_lapangan" class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                    <option value="">Semua Lapangan</option>
                    @foreach ($daftarLapangan as $lap)
                        <option value="{{ $lap->id_lapangan }}" @selected($idLapangan == $lap->id_lapangan)>{{ $lap->nama_lapangan }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="status_reservasi" class="block text-xs font-semibold text-slate-500">Status</label>
                <select id="status_reservasi" name="status_reservasi" class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                    <option value="">Semua Status</option>
                    @foreach (\App\Models\Reservasi::DAFTAR_STATUS as $kode => $label)
                        <option value="{{ $kode }}" @selected($status === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <x-btn-primary class="flex-1" loadingText="Memfilter...">Filter</x-btn-primary>
                <x-btn-secondary href="{{ route('admin.reservasi.index') }}">Reset</x-btn-secondary>
            </div>
        </div>
    </form>

    <div class="overflow-hidden rounded-2xl border border-[#DCE7E1] bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#DCE7E1] bg-[#F7FAF8] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Kode</th>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Lapangan &amp; Jadwal</th>
                        <th class="px-4 py-3">Total / DP</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E9F0EC]">
                    @forelse ($daftarReservasi as $item)
                        <tr class="hover:bg-[#F7FAF8]/70">
                            <td class="px-4 py-3 font-mono text-xs font-bold text-[#0B241E]">
                                {{ $item->kode_reservasi }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-[#0B241E]">{{ $item->pelanggan->nama_pelanggan }}</div>
                                <div class="text-xs text-slate-500">{{ $item->pelanggan->nomor_telepon }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-800">{{ $item->lapangan->nama_lapangan }}</div>
                                <div class="text-xs text-slate-500">
                                    {{ \App\Support\Format::tanggal($item->tanggal_main) }} &middot;
                                    {{ \App\Support\Format::jam($item->jam_mulai) }}–{{ \App\Support\Format::jam($item->jam_selesai) }} ({{ $item->lama_sewa }} jam)
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-bold text-[#0B241E]">{{ \App\Support\Format::rupiah($item->total_biaya) }}</div>
                                <div class="text-xs text-emerald-700">DP: {{ \App\Support\Format::rupiah($item->nominal_dp) }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <x-status-badge :status="$item->status_reservasi" />
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a href="{{ route('admin.reservasi.show', $item) }}" class="rounded-lg border border-[#C9D8D1] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-[#F7FAF8]">
                                        Kelola
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-slate-500">Tidak ada data reservasi ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>
        {{ $daftarReservasi->links() }}
    </div>
</div>
@endsection
