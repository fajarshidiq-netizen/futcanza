@extends('layouts.app')

@section('title', 'Daftar Lapangan & Cek Jadwal — Futcanza')

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-8">
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-slate-900">Daftar Lapangan &amp; Ketersediaan Jadwal</h1>
        <p class="mt-1 text-sm text-slate-500">Cari lapangan berdasarkan tanggal bermain, nama lapangan, atau kategori jam.</p>
    </div>

    <form method="GET" action="{{ route('lapangan.index') }}" class="mb-8 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-sm">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
            <div>
                <label for="tanggal" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal Main</label>
                <input
                    id="tanggal"
                    name="tanggal"
                    type="date"
                    min="{{ now()->toDateString() }}"
                    value="{{ $tanggal }}"
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
            </div>
            <div>
                <label for="nama" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Nama Lapangan</label>
                <input
                    id="nama"
                    name="nama"
                    type="text"
                    value="{{ $nama }}"
                    placeholder="Contoh: Sintetis, Vinyl..."
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
            </div>
            <div>
                <label for="kategori_jam" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori Jam</label>
                <select id="kategori_jam" name="kategori_jam" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                    <option value="">Semua Kategori</option>
                    <option value="biasa" @selected($kategoriJam === 'biasa')>Jam Biasa</option>
                    <option value="sibuk" @selected($kategoriJam === 'sibuk')>Jam Sibuk</option>
                </select>
            </div>
            <div class="flex gap-2">
                <x-btn-primary class="flex-1" loadingText="Mencari...">
                    Terapkan Filter
                </x-btn-primary>
                <x-btn-secondary href="{{ route('lapangan.index') }}">
                    Reset
                </x-btn-secondary>
            </div>
        </div>
    </form>

    <div class="mb-4 text-sm text-slate-600">
        Menampilkan jadwal untuk tanggal <strong>{{ \App\Support\Format::tanggalHari($tanggal) }}</strong>.
    </div>

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($daftarLapangan as $lapangan)
            <div class="flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="aspect-video w-full bg-slate-200 relative overflow-hidden">
                    @if ($lapangan->urlFoto())
                        <img src="{{ $lapangan->urlFoto() }}" alt="{{ $lapangan->nama_lapangan }}" class="h-full w-full object-cover">
                    @else
                        <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-emerald-100 to-emerald-200 text-emerald-900 font-bold text-sm px-4 text-center">
                            {{ $lapangan->nama_lapangan }}
                        </div>
                    @endif
                    <div class="absolute top-3 left-3">
                        <span class="rounded-full bg-white/95 px-2.5 py-1 text-xs font-semibold text-slate-800 shadow-sm">
                            {{ $lapangan->jumlah_slot_tersedia }} slot tersedia
                        </span>
                    </div>
                </div>

                <div class="flex flex-1 flex-col p-5">
                    <h2 class="text-lg font-bold text-slate-900">{{ $lapangan->nama_lapangan }}</h2>
                    <p class="mt-1 text-sm text-slate-600 flex-1">{{ $lapangan->deskripsi ?? 'Siap digunakan untuk bermain futsal.' }}</p>

                    <div class="mt-4 space-y-1.5 rounded-xl bg-slate-50 p-3 text-xs">
                        @if ($lapangan->jam_operasional_hari)
                            <div class="flex justify-between text-slate-600">
                                <span>Jam Operasional</span>
                                <span class="font-semibold text-slate-800">
                                    {{ \App\Support\Format::jam($lapangan->jam_operasional_hari->jam_buka) }} – {{ \App\Support\Format::jam($lapangan->jam_operasional_hari->jam_tutup) }}
                                </span>
                            </div>
                        @else
                            <div class="text-rose-600 font-medium">Tutup pada hari ini</div>
                        @endif

                        @foreach ($lapangan->tarif as $tarif)
                            <div class="flex justify-between text-slate-600">
                                <span>
                                    Jam {{ ucfirst($tarif->kategori_jam) }}
                                    ({{ \App\Support\Format::jam($tarif->jam_mulai) }}–{{ \App\Support\Format::jam($tarif->jam_selesai) }})
                                </span>
                                <span class="font-semibold text-emerald-700">{{ \App\Support\Format::rupiah($tarif->tarif_per_jam) }}/jam</span>
                            </div>
                        @endforeach
                    </div>

                    <a href="{{ route('lapangan.jadwal', ['lapangan' => $lapangan->id_lapangan, 'tanggal' => $tanggal]) }}"
                       class="mt-4 inline-flex w-full items-center justify-center rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                        Lihat Jadwal &amp; Pesan
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                Tidak ada lapangan yang sesuai dengan kriteria pencarian Anda.
            </div>
        @endforelse
    </div>
</div>
@endsection
