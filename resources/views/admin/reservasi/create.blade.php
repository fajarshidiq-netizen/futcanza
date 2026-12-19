@extends('layouts.admin')

@section('title', 'Buat Reservasi Manual | Futcanza')
@section('header', 'Buat Reservasi Manual (Telepon / Datang Langsung)')

@section('content')
<div class="max-w-2xl">
    <div class="mb-4">
        <a href="{{ route('admin.reservasi.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Daftar Reservasi</a>
    </div>

    <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6" x-data="{ tipe: '{{ in_array(old('tipe_pelanggan', 'baru'), ['baru', 'terdaftar'], true) ? old('tipe_pelanggan', 'baru') : 'baru' }}' }">
        <form method="POST" action="{{ route('admin.reservasi.store') }}" class="space-y-5">
            @csrf

            <div>
                <span class="block text-sm font-semibold text-slate-800 mb-2">Data Pelanggan</span>
                <div class="flex gap-4 text-sm">
                    <label class="flex items-center gap-2">
                        <input type="radio" name="tipe_pelanggan" value="baru" x-model="tipe" class="text-emerald-600 focus:ring-emerald-500">
                        <span>Pelanggan Baru (Tanpa Akun / Walk-in)</span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="radio" name="tipe_pelanggan" value="terdaftar" x-model="tipe" class="text-emerald-600 focus:ring-emerald-500">
                        <span>Pilih Pelanggan Terdaftar</span>
                    </label>
                </div>
            </div>

            <div x-show="tipe === 'terdaftar'" x-cloak>
                <label for="id_pelanggan" class="block text-sm font-medium text-slate-700">Pilih Pelanggan</label>
                <select id="id_pelanggan" name="id_pelanggan" class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3.5 py-2.5 text-sm">
                    <option value="">-- Pilih Pelanggan --</option>
                    @foreach ($daftarPelanggan as $pel)
                        <option value="{{ $pel->id_pelanggan }}" @selected(old('id_pelanggan') == $pel->id_pelanggan)>
                            {{ $pel->nama_pelanggan }} ({{ $pel->nomor_telepon }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div x-show="tipe === 'baru'" class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nama_pelanggan" class="block text-sm font-medium text-slate-700">Nama Pelanggan</label>
                    <input id="nama_pelanggan" name="nama_pelanggan" type="text" value="{{ old('nama_pelanggan') }}" placeholder="Contoh: Deni Kurniawan" class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="nomor_telepon" class="block text-sm font-medium text-slate-700">Nomor Telepon / WA</label>
                    <input id="nomor_telepon" name="nomor_telepon" type="text" value="{{ old('nomor_telepon') }}" placeholder="0812..." class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <hr class="border-[#DCE7E1]">

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="id_lapangan" class="block text-sm font-medium text-slate-700">Lapangan</label>
                    <select id="id_lapangan" name="id_lapangan" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3.5 py-2.5 text-sm">
                        @foreach ($daftarLapangan as $lap)
                            <option value="{{ $lap->id_lapangan }}" @selected(old('id_lapangan') == $lap->id_lapangan)>{{ $lap->nama_lapangan }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="tanggal_main" class="block text-sm font-medium text-slate-700">Tanggal Main</label>
                    <input id="tanggal_main" name="tanggal_main" type="date" min="{{ now()->toDateString() }}" value="{{ old('tanggal_main', now()->toDateString()) }}" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label for="jam_mulai" class="block text-sm font-medium text-slate-700">Jam Mulai</label>
                    <select id="jam_mulai" name="jam_mulai" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3.5 py-2.5 text-sm">
                        @for ($jam = 8; $jam <= 22; $jam++)
                            @php $jamStr = sprintf('%02d:00', $jam); @endphp
                            <option value="{{ $jamStr }}" @selected(old('jam_mulai') === $jamStr)>{{ $jamStr }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label for="lama_sewa" class="block text-sm font-medium text-slate-700">Lama Sewa (Jam)</label>
                    <input id="lama_sewa" name="lama_sewa" type="number" min="1" max="15" value="{{ old('lama_sewa', 1) }}" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="opsi_pembayaran" class="block text-sm font-medium text-slate-700">Opsi Pembayaran</label>
                    <select id="opsi_pembayaran" name="opsi_pembayaran" class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3.5 py-2.5 text-sm">
                        <option value="dp" @selected(old('opsi_pembayaran', 'dp') === 'dp')>DP (30% atau sesuai pengaturan)</option>
                        <option value="lunas" @selected(old('opsi_pembayaran') === 'lunas')>Lunas (total biaya)</option>
                    </select>
                </div>
                <div>
                    <label for="status_awal" class="block text-sm font-medium text-slate-700">Status Awal Reservasi</label>
                    <select id="status_awal" name="status_awal" class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3.5 py-2.5 text-sm">
                        <option value="menunggu_pembayaran" @selected(old('status_awal', 'menunggu_pembayaran') === 'menunggu_pembayaran')>Menunggu Pembayaran (belum bayar)</option>
                        <option value="dikonfirmasi" @selected(old('status_awal') === 'dikonfirmasi')>Dikonfirmasi (catat pembayaran tunai)</option>
                    </select>
                </div>
            </div>
            <p class="text-xs text-slate-500">
                Status <strong>Dikonfirmasi</strong> otomatis mencatat pembayaran tunai sesuai nominal DP atau lunas sesuai opsi pembayaran.
            </p>

            <div class="flex gap-3 pt-2">
                <x-btn-primary loadingText="Menyimpan reservasi...">Simpan Reservasi</x-btn-primary>
                <x-btn-secondary href="{{ route('admin.reservasi.index') }}">Batal</x-btn-secondary>
            </div>
        </form>
    </div>
</div>
@endsection
