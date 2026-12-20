@extends('layouts.app')

@section('title', 'Jadwal Lapangan | Futcanza')

@section('content')
<div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
    <div class="flex flex-col gap-4 border-b border-[#DCE5F0] pb-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="font-display text-4xl font-bold leading-none text-[#10233F] sm:text-5xl">Cari lapangan</h1>
            <p class="mt-2 max-w-xl text-sm leading-relaxed text-slate-600">Pilih tanggal main, saring berdasarkan nama lapangan atau kategori jam, lalu buka jadwal untuk melihat slot yang masih kosong.</p>
        </div>
        <div class="shrink-0 rounded-xl border border-[#DCE5F0] bg-white px-4 py-3">
            <div class="text-[11px] font-medium text-slate-500">Jadwal untuk</div>
            <div class="mt-0.5 font-display text-xl font-bold leading-none text-[#10233F]">{{ \App\Support\Format::tanggalHari($tanggal) }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('lapangan.index') }}" class="mt-6 rounded-2xl border border-[#DCE5F0] bg-white p-4 sm:p-5">
        <div class="grid items-end gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label for="tanggal" class="block text-xs font-medium text-slate-600">Tanggal main</label>
                <input
                    id="tanggal"
                    name="tanggal"
                    type="date"
                    min="{{ now()->toDateString() }}"
                    value="{{ $tanggal }}"
                    class="mt-1.5 w-full rounded-lg border border-[#C9D6E5] bg-white px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                >
            </div>
            <div>
                <label for="nama" class="block text-xs font-medium text-slate-600">Nama lapangan</label>
                <input
                    id="nama"
                    name="nama"
                    type="text"
                    value="{{ $nama }}"
                    placeholder="Contoh: Sintetis, Vinyl"
                    class="mt-1.5 w-full rounded-lg border border-[#C9D6E5] bg-white px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200"
                >
            </div>
            <div>
                <label for="kategori_jam" class="block text-xs font-medium text-slate-600">Kategori jam</label>
                <select id="kategori_jam" name="kategori_jam" class="mt-1.5 w-full rounded-lg border border-[#C9D6E5] bg-white px-3.5 py-2.5 text-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200">
                    <option value="">Semua kategori</option>
                    <option value="biasa" @selected($kategoriJam === 'biasa')>Jam biasa (siang/sore)</option>
                    <option value="sibuk" @selected($kategoriJam === 'sibuk')>Jam sibuk (malam)</option>
                </select>
            </div>
            <div class="flex gap-2">
                <x-btn-primary class="flex-1" loadingText="Mencari...">
                    Terapkan filter
                </x-btn-primary>
                <x-btn-secondary href="{{ route('lapangan.index') }}">
                    Reset
                </x-btn-secondary>
            </div>
        </div>
    </form>

    <div class="mb-4 mt-8 flex flex-wrap items-baseline justify-between gap-2">
        <h2 class="font-display text-2xl font-bold text-[#10233F]">Lapangan tersedia</h2>
        <p class="text-xs text-slate-500">{{ $daftarLapangan->count() }} lapangan untuk {{ \App\Support\Format::tanggalHari($tanggal) }}</p>
    </div>

    <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($daftarLapangan as $lapangan)
            <article class="flex flex-col rounded-2xl border border-[#DCE5F0] bg-white p-5 transition hover:border-blue-300">
                <div class="flex items-start justify-between gap-3">
                    <h3 class="font-display text-2xl font-bold leading-tight text-[#10233F]">{{ $lapangan->nama_lapangan }}</h3>
                    <span class="shrink-0 rounded-full bg-[#EFF6FE] px-2.5 py-1 text-[11px] font-semibold text-[#10233F]">
                        {{ $lapangan->jumlah_slot_tersedia }} slot tersedia
                    </span>
                </div>

                <div class="mt-3 flex flex-1 flex-col">
                    <p class="mt-1 flex-1 text-sm leading-relaxed text-slate-600">{{ $lapangan->deskripsi ?? 'Siap digunakan untuk bermain futsal.' }}</p>

                    <dl class="mt-4 space-y-1.5 rounded-xl border border-[#E9F0F8] bg-[#F7FAFD] p-3 text-xs">
                        @if ($lapangan->jam_operasional_hari)
                            <div class="flex justify-between gap-3 text-slate-600">
                                <dt>Jam operasional</dt>
                                <dd class="font-semibold text-[#10233F] tabular-nums">
                                    {{ \App\Support\Format::jam($lapangan->jam_operasional_hari->jam_buka) }}–{{ \App\Support\Format::jam($lapangan->jam_operasional_hari->jam_tutup) }}
                                </dd>
                            </div>
                        @else
                            <div class="font-medium text-rose-600">Tutup pada hari ini</div>
                        @endif

                        @foreach ($lapangan->tarif as $tarif)
                            <div class="flex justify-between gap-3 text-slate-600">
                                <dt>
                                    {{ ucfirst($tarif->kategori_jam) }}
                                    <span class="text-slate-400">({{ \App\Support\Format::jam($tarif->jam_mulai) }}–{{ \App\Support\Format::jam($tarif->jam_selesai) }})</span>
                                </dt>
                                <dd class="shrink-0 font-semibold text-blue-800 tabular-nums">{{ \App\Support\Format::rupiah($tarif->tarif_per_jam) }}/jam</dd>
                            </div>
                        @endforeach
                    </dl>

                    <a href="{{ route('lapangan.jadwal', ['lapangan' => $lapangan->id_lapangan, 'tanggal' => $tanggal]) }}"
                       class="mt-4 inline-flex w-full items-center justify-center rounded-xl bg-[#10233F] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1B3558]">
                        Lihat jadwal &amp; pesan
                    </a>
                </div>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-[#CBD8E6] bg-white p-10 text-center">
                <p class="font-display text-2xl font-bold text-[#10233F]">Tidak ada lapangan yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Coba ubah tanggal, nama lapangan, atau kategori jam.</p>
                <a href="{{ route('lapangan.index') }}" class="mt-3 inline-block text-sm font-semibold text-blue-800 hover:underline">Reset filter</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
