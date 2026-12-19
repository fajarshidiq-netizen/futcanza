@extends('layouts.admin')

@section('title', 'Kelola Lapangan | Futcanza')
@section('header', 'Kelola Lapangan & Jam Operasional')

@section('content')
<div class="space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <p class="text-sm text-slate-600">Lapangan tidak dihapus untuk menjaga keutuhan riwayat reservasi. Gunakan tombol Nonaktifkan bila lapangan tutup sementara.</p>
        <a href="{{ route('admin.lapangan.create') }}" class="inline-flex items-center justify-center rounded-xl bg-[#0B241E] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#123A30] shrink-0">
            + Tambah Lapangan
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl border border-[#DCE7E1] bg-white">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-[#DCE7E1] bg-[#F7FAF8] text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Lapangan</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Hari Operasional</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E9F0EC]">
                    @forelse ($daftarLapangan as $lapangan)
                        <tr class="hover:bg-[#F7FAF8]/70">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    @if ($lapangan->urlFoto())
                                        <img src="{{ $lapangan->urlFoto() }}" alt="{{ $lapangan->nama_lapangan }}" class="h-12 w-16 rounded-lg object-cover border border-[#DCE7E1]">
                                    @else
                                        <div class="flex h-12 w-16 items-center justify-center rounded-lg bg-emerald-100 text-xs font-bold text-emerald-800">
                                            Foto
                                        </div>
                                    @endif
                                    <div>
                                        <div class="font-bold text-[#0B241E]">{{ $lapangan->nama_lapangan }}</div>
                                        <div class="text-xs text-slate-500 line-clamp-1 max-w-md">{{ $lapangan->deskripsi }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <x-status-badge :status="$lapangan->status" />
                            </td>
                            <td class="px-5 py-4 text-slate-600">
                                {{ $lapangan->jam_operasional_count }} hari / minggu
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    <a href="{{ route('admin.tarif.index', $lapangan) }}" class="rounded-lg border border-[#C9D8D1] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-[#F7FAF8]">
                                        Tarif
                                    </a>
                                    <a href="{{ route('admin.jam-operasional.edit', $lapangan) }}" class="rounded-lg border border-[#C9D8D1] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-[#F7FAF8]">
                                        Jam Operasional
                                    </a>
                                    <a href="{{ route('admin.lapangan.edit', $lapangan) }}" class="rounded-lg border border-[#C9D8D1] bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-[#F7FAF8]">
                                        Ubah
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.lapangan.toggle-status', $lapangan) }}"
                                        @if ($lapangan->status === 'aktif')
                                            data-confirm="Nonaktifkan {{ $lapangan->nama_lapangan }}? Pelanggan tidak akan bisa memesan lapangan ini sampai diaktifkan kembali."
                                        @endif
                                    >
                                        @csrf
                                        @method('PATCH')
                                        @if ($lapangan->status === 'aktif')
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                                Nonaktifkan
                                            </button>
                                        @else
                                            <button type="submit" class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100">
                                                Aktifkan
                                            </button>
                                        @endif
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-slate-500">Belum ada data lapangan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
