@extends('layouts.admin')

@section('title', "Tarif {$lapangan->nama_lapangan} | Futcanza")
@section('header', "Kelola Tarif: {$lapangan->nama_lapangan}")

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.lapangan.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Daftar Lapangan</a>
        <a href="{{ route('lapangan.jadwal', ['lapangan' => $lapangan, 'tanggal' => now()->toDateString()]) }}" target="_blank" class="text-sm font-semibold text-slate-600 hover:underline">Lihat jadwal publik</a>
    </div>

    <div class="rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">
        Tarif disalin (snapshot) ke setiap reservasi saat pemesanan. Mengubah tarif <strong>tidak</strong> mengubah total biaya reservasi lama.
        Rentang jam antar tarif pada satu lapangan tidak boleh tumpang tindih.
    </div>

    <div class="grid gap-6 lg:grid-cols-12 items-start">
        <!-- Form Tambah Tarif -->
        <div class="lg:col-span-4 rounded-2xl border border-[#DCE7E1] bg-white p-5">
            <h2 class="text-base font-bold text-[#0B241E] mb-1">Tambah Tarif</h2>
            <p class="text-xs text-slate-500 mb-4">Contoh: jam biasa 08:00–17:00, jam sibuk 17:00–23:00.</p>

            <form method="POST" action="{{ route('admin.tarif.store', $lapangan) }}" class="space-y-4">
                @csrf

                <div>
                    <label for="kategori_jam" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Kategori Jam</label>
                    <select id="kategori_jam" name="kategori_jam" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                        <option value="biasa" @selected(old('kategori_jam') === 'biasa')>Jam Biasa</option>
                        <option value="sibuk" @selected(old('kategori_jam') === 'sibuk')>Jam Sibuk</option>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="jam_mulai" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Jam Mulai</label>
                        <input id="jam_mulai" name="jam_mulai" type="time" value="{{ old('jam_mulai', '08:00') }}" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="jam_selesai" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Jam Selesai</label>
                        <input id="jam_selesai" name="jam_selesai" type="time" value="{{ old('jam_selesai', '17:00') }}" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label for="tarif_per_jam" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Tarif per Jam (Rp)</label>
                    <input id="tarif_per_jam" name="tarif_per_jam" type="number" min="0" step="500" value="{{ old('tarif_per_jam', 100000) }}" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                </div>

                <x-btn-primary class="w-full" loadingText="Menyimpan...">Tambah Tarif</x-btn-primary>
            </form>
        </div>

        <!-- Daftar Tarif -->
        <div class="lg:col-span-8 space-y-4">
            @forelse ($daftarTarif as $tarif)
                <div class="rounded-2xl border border-[#DCE7E1] bg-white p-4">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold uppercase tracking-wide {{ $tarif->kategori_jam === 'sibuk' ? 'bg-orange-100 text-orange-800' : 'bg-emerald-100 text-emerald-800' }}">
                                Jam {{ ucfirst($tarif->kategori_jam) }}
                            </span>
                            <span class="text-sm font-semibold text-[#0B241E]">{{ \App\Support\Format::jam($tarif->jam_mulai) }}–{{ \App\Support\Format::jam($tarif->jam_selesai) }}</span>
                            <span class="text-sm text-slate-500">&middot; {{ \App\Support\Format::rupiah($tarif->tarif_per_jam) }}/jam</span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
                        <form method="POST" action="{{ route('admin.tarif.update', $tarif) }}" class="grid flex-1 gap-3 sm:grid-cols-4 items-end">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-500">Kategori</label>
                                <select name="kategori_jam" class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-2 py-1.5 text-sm">
                                    <option value="biasa" @selected($tarif->kategori_jam === 'biasa')>Biasa</option>
                                    <option value="sibuk" @selected($tarif->kategori_jam === 'sibuk')>Sibuk</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-500">Mulai</label>
                                <input type="time" name="jam_mulai" value="{{ \App\Support\Format::jam($tarif->jam_mulai) }}" required class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-2 py-1.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-500">Selesai</label>
                                <input type="time" name="jam_selesai" value="{{ \App\Support\Format::jam($tarif->jam_selesai) }}" required class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-2 py-1.5 text-sm">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-500">Tarif (Rp)</label>
                                <input type="number" name="tarif_per_jam" min="0" step="500" value="{{ (int) $tarif->tarif_per_jam }}" required class="mt-1 w-full rounded-lg border border-[#C9D8D1] px-2 py-1.5 text-sm">
                            </div>
                            <div class="sm:col-span-4">
                                <x-btn-primary class="w-full sm:w-auto" loadingText="Menyimpan...">Simpan Perubahan</x-btn-primary>
                            </div>
                        </form>

                        <form method="POST" action="{{ route('admin.tarif.destroy', $tarif) }}" data-confirm="Hapus tarif {{ \App\Support\Format::jam($tarif->jam_mulai) }} s.d. {{ \App\Support\Format::jam($tarif->jam_selesai) }}? Reservasi lama tetap aman." class="shrink-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-100">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-[#C9D8D1] bg-white p-10 text-center text-sm text-slate-500">
                    Belum ada tarif untuk lapangan ini. Tambahkan tarif agar pelanggan dapat memesan.
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
