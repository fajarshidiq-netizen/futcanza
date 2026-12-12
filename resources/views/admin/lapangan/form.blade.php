@extends('layouts.admin')

@php $sedangUbah = $lapangan->exists; @endphp

@section('title', ($sedangUbah ? 'Ubah Lapangan' : 'Tambah Lapangan') . ' — Futcanza')
@section('header', $sedangUbah ? 'Ubah Data Lapangan' : 'Tambah Lapangan Baru')

@section('content')
<div class="max-w-2xl">
    <div class="mb-4">
        <a href="{{ route('admin.lapangan.index') }}" class="text-sm font-medium text-emerald-700 hover:underline">&larr; Kembali ke Daftar Lapangan</a>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form
            method="POST"
            action="{{ $sedangUbah ? route('admin.lapangan.update', $lapangan) : route('admin.lapangan.store') }}"
            enctype="multipart/form-data"
            class="space-y-4"
        >
            @csrf
            @if ($sedangUbah)
                @method('PUT')
            @endif

            <div>
                <label for="nama_lapangan" class="block text-sm font-medium text-slate-700">Nama Lapangan</label>
                <input
                    id="nama_lapangan"
                    name="nama_lapangan"
                    type="text"
                    value="{{ old('nama_lapangan', $lapangan->nama_lapangan) }}"
                    required
                    placeholder="Contoh: Lapangan D - Sintetis"
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                @error('nama_lapangan')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="deskripsi" class="block text-sm font-medium text-slate-700">Deskripsi Lapangan</label>
                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    rows="3"
                    placeholder="Jenis rumput/lantai, fasilitas pendukung, dll."
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >{{ old('deskripsi', $lapangan->deskripsi) }}</textarea>
            </div>

            <div>
                <label for="foto" class="block text-sm font-medium text-slate-700">Foto Lapangan (JPG/PNG, maks. 2 MB)</label>
                @if ($lapangan->urlFoto())
                    <div class="my-2">
                        <img src="{{ $lapangan->urlFoto() }}" alt="{{ $lapangan->nama_lapangan }}" class="h-28 w-44 rounded-lg object-cover border border-slate-200">
                    </div>
                @endif
                <input
                    id="foto"
                    name="foto"
                    type="file"
                    accept="image/jpeg,image/png"
                    class="mt-1.5 block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-emerald-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100"
                >
                @error('foto')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="status" class="block text-sm font-medium text-slate-700">Status</label>
                <select id="status" name="status" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                    <option value="aktif" @selected(old('status', $lapangan->status) === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected(old('status', $lapangan->status) === 'nonaktif')>Nonaktif</option>
                </select>
            </div>

            <div class="flex gap-3 pt-2">
                <x-btn-primary loadingText="Menyimpan...">
                    {{ $sedangUbah ? 'Simpan Perubahan' : 'Tambah Lapangan' }}
                </x-btn-primary>
                <x-btn-secondary href="{{ route('admin.lapangan.index') }}">Batal</x-btn-secondary>
            </div>
        </form>
    </div>
</div>
@endsection
