@extends('layouts.admin')

@section('title', 'Blokir Slot Jadwal — Futcanza')
@section('header', 'Kelola Blokir Slot Jadwal')

@section('content')
<div class="grid gap-6 lg:grid-cols-12 items-start">
    <!-- Form Tambah Blokir Slot -->
    <div class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-bold text-slate-900 mb-1">Blokir Slot Baru</h2>
        <p class="text-xs text-slate-500 mb-4">Gunakan untuk perawatan lapangan atau acara internal. Sistem mencegah pemblokiran jika bentrok dengan reservasi aktif.</p>

        <form method="POST" action="{{ route('admin.blokir-slot.store') }}" class="space-y-4">
            @csrf

            <div>
                <label for="id_lapangan" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Lapangan</label>
                <select id="id_lapangan" name="id_lapangan" required class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach ($daftarLapangan as $lap)
                        <option value="{{ $lap->id_lapangan }}" @selected(old('id_lapangan') == $lap->id_lapangan)>{{ $lap->nama_lapangan }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="tanggal" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal</label>
                <input
                    id="tanggal"
                    name="tanggal"
                    type="date"
                    min="{{ now()->toDateString() }}"
                    value="{{ old('tanggal', now()->toDateString()) }}"
                    required
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="jam_mulai" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Jam Mulai</label>
                    <input
                        id="jam_mulai"
                        name="jam_mulai"
                        type="time"
                        value="{{ old('jam_mulai', '08:00') }}"
                        required
                        class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                </div>
                <div>
                    <label for="jam_selesai" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Jam Selesai</label>
                    <input
                        id="jam_selesai"
                        name="jam_selesai"
                        type="time"
                        value="{{ old('jam_selesai', '10:00') }}"
                        required
                        class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    >
                </div>
            </div>

            <div>
                <label for="alasan" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Alasan Blokir</label>
                <input
                    id="alasan"
                    name="alasan"
                    type="text"
                    value="{{ old('alasan') }}"
                    required
                    placeholder="Contoh: Perbaikan jaring / Turnamen internal"
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                >
            </div>

            <x-btn-primary class="w-full" loadingText="Menyimpan...">
                Blokir Slot
            </x-btn-primary>
        </form>
    </div>

    <!-- Daftar Slot Terblokir -->
    <div class="lg:col-span-8 space-y-4">
        <form method="GET" action="{{ route('admin.blokir-slot.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm flex flex-wrap gap-3 items-end">
            <div>
                <label for="filter_lapangan" class="block text-xs font-semibold text-slate-500">Lapangan</label>
                <select id="filter_lapangan" name="id_lapangan" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Lapangan</option>
                    @foreach ($daftarLapangan as $lap)
                        <option value="{{ $lap->id_lapangan }}" @selected($idLapangan == $lap->id_lapangan)>{{ $lap->nama_lapangan }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="filter_tanggal" class="block text-xs font-semibold text-slate-500">Tanggal</label>
                <input id="filter_tanggal" name="tanggal" type="date" value="{{ $tanggal }}" class="mt-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <x-btn-secondary type="submit">Filter</x-btn-secondary>
            <x-btn-secondary href="{{ route('admin.blokir-slot.index') }}">Reset</x-btn-secondary>
        </form>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Tanggal &amp; Jam</th>
                            <th class="px-4 py-3">Lapangan</th>
                            <th class="px-4 py-3">Alasan</th>
                            <th class="px-4 py-3">Admin</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse ($daftarBlokir as $blokir)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-slate-900">{{ \App\Support\Format::tanggal($blokir->tanggal) }}</div>
                                    <div class="text-xs text-slate-500">{{ \App\Support\Format::jam($blokir->jam_mulai) }} – {{ \App\Support\Format::jam($blokir->jam_selesai) }}</div>
                                </td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $blokir->lapangan->nama_lapangan }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $blokir->alasan }}</td>
                                <td class="px-4 py-3 text-xs text-slate-500">{{ $blokir->pembuat->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.blokir-slot.destroy', $blokir) }}" data-confirm="Buka kembali pemblokiran slot ini?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                            Hapus Blokir
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500">Belum ada slot yang diblokir.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            {{ $daftarBlokir->links() }}
        </div>
    </div>
</div>
@endsection
