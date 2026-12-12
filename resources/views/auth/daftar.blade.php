@extends('layouts.app')

@section('title', 'Daftar Akun Pelanggan — Futcanza')

@section('content')
<div class="mx-auto max-w-md px-4 py-10 sm:py-14">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-slate-900">Daftar Akun Pelanggan</h1>
            <p class="mt-1 text-sm text-slate-500">Buat akun untuk melakukan reservasi lapangan di Telaga Futsal.</p>
        </div>

        <form method="POST" action="{{ route('daftar.proses') }}" class="space-y-4">
            @csrf

            <div>
                <label for="nama" class="block text-sm font-medium text-slate-700">Nama Lengkap</label>
                <input
                    id="nama"
                    name="nama"
                    type="text"
                    value="{{ old('nama') }}"
                    required
                    autofocus
                    placeholder="Contoh: Budi Santoso"
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                @error('nama')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Alamat Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    placeholder="budi@email.com"
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                @error('email')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="nomor_telepon" class="block text-sm font-medium text-slate-700">Nomor Telepon / WhatsApp</label>
                <input
                    id="nomor_telepon"
                    name="nomor_telepon"
                    type="text"
                    value="{{ old('nomor_telepon') }}"
                    required
                    placeholder="081234567890"
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                @error('nomor_telepon')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="kata_sandi" class="block text-sm font-medium text-slate-700">Kata Sandi</label>
                <input
                    id="kata_sandi"
                    name="kata_sandi"
                    type="password"
                    required
                    placeholder="Minimal 6 karakter"
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                @error('kata_sandi')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="kata_sandi_confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi Kata Sandi</label>
                <input
                    id="kata_sandi_confirmation"
                    name="kata_sandi_confirmation"
                    type="password"
                    required
                    placeholder="Ulangi kata sandi"
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
            </div>

            <x-btn-primary class="w-full" loadingText="Mendaftarkan akun...">
                Daftar Sekarang
            </x-btn-primary>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Sudah punya akun?
            <a href="{{ route('masuk') }}" class="font-semibold text-emerald-700 hover:underline">Masuk di sini</a>
        </p>
    </div>
</div>
@endsection
