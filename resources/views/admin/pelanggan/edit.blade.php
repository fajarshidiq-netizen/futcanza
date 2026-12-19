@extends('layouts.admin')

@section('title', "Ubah Pelanggan {$pelanggan->nama_pelanggan} | Futcanza")
@section('header', 'Ubah Data Pelanggan')

@section('content')
<div class="max-w-2xl space-y-5">
    <div>
        <a href="{{ route('admin.pelanggan.show', $pelanggan) }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Detail Pelanggan</a>
    </div>

    <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6">
        <form method="POST" action="{{ route('admin.pelanggan.update', $pelanggan) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="nama_pelanggan" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Nama Pelanggan</label>
                <input id="nama_pelanggan" name="nama_pelanggan" type="text" value="{{ old('nama_pelanggan', $pelanggan->nama_pelanggan) }}" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
            </div>

            <div>
                <label for="nomor_telepon" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Nomor Telepon</label>
                <input id="nomor_telepon" name="nomor_telepon" type="text" value="{{ old('nomor_telepon', $pelanggan->nomor_telepon) }}" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
            </div>

            <div>
                <label for="catatan" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan</label>
                <textarea id="catatan" name="catatan" rows="3" class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">{{ old('catatan', $pelanggan->catatan) }}</textarea>
            </div>

            <div class="rounded-xl border border-[#DCE7E1] bg-[#F7FAF8] p-4">
                <input type="hidden" name="sering_tidak_hadir" value="0">
                <label class="flex items-start gap-3 text-sm text-slate-700">
                    <input type="checkbox" name="sering_tidak_hadir" value="1" @checked(old('sering_tidak_hadir', $pelanggan->sering_tidak_hadir)) class="mt-0.5 h-4 w-4 rounded border-[#C9D8D1] text-emerald-600 focus:ring-emerald-500">
                    <span>
                        <span class="font-semibold text-[#0B241E]">Tandai sebagai sering tidak hadir</span>
                        <span class="block text-xs text-slate-500">Jumlah tidak hadir saat ini {{ $pelanggan->jumlah_tidak_hadir }}x, ambang {{ $ambang }}x. Anda dapat menandai manual atau memakai tombol Terapkan Ambang di halaman detail.</span>
                    </span>
                </label>
            </div>

            <div class="flex gap-3">
                <x-btn-primary loadingText="Menyimpan...">Simpan Perubahan</x-btn-primary>
                <x-btn-secondary href="{{ route('admin.pelanggan.show', $pelanggan) }}">Batal</x-btn-secondary>
            </div>
        </form>
    </div>
</div>
@endsection
