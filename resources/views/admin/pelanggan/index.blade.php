@extends('layouts.admin')

@section('title', 'Data Pelanggan | Futcanza')
@section('header', 'Data Pelanggan & Riwayat Sewa')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">Kelola data pelanggan, pantau riwayat sewa, dan tandai pelanggan yang sering tidak hadir. Ambang saat ini: <strong>{{ $ambang }} kali</strong>.</p>
    </div>

    <form method="GET" action="{{ route('admin.pelanggan.index') }}" class="rounded-2xl border border-[#DCE7E1] bg-white p-4 flex flex-wrap gap-3 items-end">
        <div class="min-w-[220px] flex-1">
            <label for="cari" class="block text-xs font-semibold text-slate-500">Nama / Telepon / Email</label>
            <input id="cari" name="cari" type="text" value="{{ $cari }}" placeholder="Cari pelanggan..." class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
        </div>
        <div>
            <label for="sering_tidak_hadir" class="block text-xs font-semibold text-slate-500">Penanda</label>
            <select id="sering_tidak_hadir" name="sering_tidak_hadir" class="mt-1 rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                <option value="" @selected($sering === '')>Semua</option>
                <option value="1" @selected($sering === '1')>Sering tidak hadir</option>
                <option value="0" @selected($sering === '0')>Tidak ditandai</option>
            </select>
        </div>
        <x-btn-primary loadingText="Memfilter...">Filter</x-btn-primary>
        <x-btn-secondary href="{{ route('admin.pelanggan.index') }}">Reset</x-btn-secondary>
    </form>

    <div class="overflow-hidden rounded-2xl border border-[#DCE7E1] bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#DCE7E1] bg-[#F7FAF8] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Pelanggan</th>
                        <th class="px-4 py-3">Akun</th>
                        <th class="px-4 py-3 text-center">Reservasi</th>
                        <th class="px-4 py-3 text-center">Tidak Hadir</th>
                        <th class="px-4 py-3">Penanda</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E9F0EC]">
                    @forelse ($daftarPelanggan as $pelanggan)
                        <tr class="hover:bg-[#F7FAF8]/70">
                            <td class="px-4 py-3">
                                <div class="font-semibold text-[#0B241E]">{{ $pelanggan->nama_pelanggan }}</div>
                                <div class="text-xs text-slate-500">{{ $pelanggan->nomor_telepon }}</div>
                                @if ($pelanggan->catatan)
                                    <div class="mt-0.5 text-[11px] text-slate-400 line-clamp-1">{{ $pelanggan->catatan }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($pelanggan->pengguna)
                                    <div class="text-xs font-medium text-slate-700">Terdaftar</div>
                                    <div class="text-[11px] text-slate-500">{{ $pelanggan->pengguna->email }}</div>
                                @else
                                    <span class="rounded-full bg-[#EDF1EF] px-2 py-0.5 text-[11px] font-semibold text-slate-600">Walk-in / Telepon</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center font-semibold text-slate-800">{{ $pelanggan->reservasi_count }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="font-bold {{ $pelanggan->jumlah_tidak_hadir > 0 ? 'text-rose-700' : 'text-slate-500' }}">{{ $pelanggan->jumlah_tidak_hadir }}x</span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($pelanggan->sering_tidak_hadir)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-rose-300 bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-800">
                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span> Sering Tidak Hadir
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#DCE7E1] bg-[#EDF1EF] px-2.5 py-0.5 text-xs font-semibold text-slate-600">Normal</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a href="{{ route('admin.pelanggan.show', $pelanggan) }}" class="rounded-lg border border-[#C9D8D1] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-[#F7FAF8]">Riwayat</a>
                                    <a href="{{ route('admin.pelanggan.edit', $pelanggan) }}" class="rounded-lg border border-[#C9D8D1] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-[#F7FAF8]">Ubah</a>
                                    <form method="POST" action="{{ route('admin.pelanggan.terapkan-ambang', $pelanggan) }}" data-confirm="Terapkan ambang {{ $ambang }} kali tidak hadir pada pelanggan ini?">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100">Terapkan Ambang</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">Tidak ada data pelanggan ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $daftarPelanggan->links() }}</div>
</div>
@endsection
