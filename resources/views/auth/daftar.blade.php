@extends('layouts.app')

@section('title', 'Daftar Akun Pelanggan | Futcanza')

@php
    $kelasInput = 'mt-1.5 w-full rounded-lg border border-[#C9D8D1] bg-white px-3.5 py-2.5 text-sm text-slate-800 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200';
@endphp

@section('content')
<div class="mx-auto max-w-4xl px-4 py-10 sm:py-14">
    <div class="overflow-hidden rounded-3xl border border-[#DCE7E1] bg-white lg:grid lg:grid-cols-[0.9fr_1.1fr]">
        <aside class="relative hidden overflow-hidden bg-[#0B241E] p-8 text-white lg:block">
            <svg class="pointer-events-none absolute -bottom-20 -right-24 h-[380px] w-[380px] text-emerald-300/10" viewBox="0 0 380 380" fill="none" aria-hidden="true">
                <rect x="1" y="1" width="378" height="378" rx="28" stroke="currentColor" stroke-width="3"/>
                <line x1="190" y1="1" x2="190" y2="379" stroke="currentColor" stroke-width="3"/>
                <circle cx="190" cy="190" r="66" stroke="currentColor" stroke-width="3"/>
                <circle cx="190" cy="190" r="5" fill="currentColor"/>
                <rect x="1" y="104" width="60" height="172" stroke="currentColor" stroke-width="3"/>
                <rect x="319" y="104" width="60" height="172" stroke="currentColor" stroke-width="3"/>
            </svg>

            <div class="relative flex h-full flex-col justify-between">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-400 font-display text-2xl font-bold leading-none text-[#062018]">F</span>
                        <div>
                            <div class="font-display text-xl font-bold leading-none tracking-wide">FUTCANZA</div>
                            <div class="mt-1 text-[11px] font-medium text-emerald-200/70">Telaga Futsal</div>
                        </div>
                    </div>

                    <h2 class="mt-10 font-display text-4xl font-bold leading-[0.95]">Tim Anda<br>butuh jadwal.</h2>
                    <p class="mt-3 max-w-xs text-sm leading-relaxed text-emerald-50/75">Buat satu akun untuk memesan lapangan, membayar DP, dan mengelola semua reservasi Anda.</p>
                </div>

                <ul class="mt-10 space-y-2.5 text-xs text-emerald-100/70">
                    <li class="flex items-center gap-2"><span class="h-1 w-1 rounded-full bg-emerald-400"></span>Pesan lebih cepat tanpa isi ulang data</li>
                    <li class="flex items-center gap-2"><span class="h-1 w-1 rounded-full bg-emerald-400"></span>Bayar DP dengan QRIS</li>
                    <li class="flex items-center gap-2"><span class="h-1 w-1 rounded-full bg-emerald-400"></span>Ajukan perubahan jadwal dari akun</li>
                </ul>
            </div>
        </aside>

        <div class="p-6 sm:p-8">
            <div class="mb-6">
                <h1 class="font-display text-3xl font-bold leading-none text-[#0B241E] sm:text-4xl">Daftar akun pelanggan</h1>
                <p class="mt-2 text-sm text-slate-600">Buat akun untuk melakukan reservasi lapangan di Telaga Futsal.</p>
            </div>

            <form method="POST" action="{{ route('daftar.proses') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="nama" class="block text-xs font-medium text-slate-600">Nama lengkap</label>
                    <input
                        id="nama"
                        name="nama"
                        type="text"
                        value="{{ old('nama') }}"
                        required
                        autofocus
                        placeholder="Contoh: Budi Santoso"
                        class="{{ $kelasInput }}"
                    >
                    @error('nama')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="email" class="block text-xs font-medium text-slate-600">Alamat email</label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            placeholder="budi@email.com"
                            class="{{ $kelasInput }}"
                        >
                        @error('email')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="nomor_telepon" class="block text-xs font-medium text-slate-600">Telepon / WhatsApp</label>
                        <input
                            id="nomor_telepon"
                            name="nomor_telepon"
                            type="text"
                            value="{{ old('nomor_telepon') }}"
                            required
                            placeholder="081234567890"
                            class="{{ $kelasInput }}"
                        >
                        @error('nomor_telepon')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="kata_sandi" class="block text-xs font-medium text-slate-600">Kata sandi</label>
                        <input
                            id="kata_sandi"
                            name="kata_sandi"
                            type="password"
                            required
                            placeholder="Minimal 6 karakter"
                            class="{{ $kelasInput }}"
                        >
                        @error('kata_sandi')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="kata_sandi_confirmation" class="block text-xs font-medium text-slate-600">Ulangi kata sandi</label>
                        <input
                            id="kata_sandi_confirmation"
                            name="kata_sandi_confirmation"
                            type="password"
                            required
                            placeholder="Ulangi kata sandi"
                            class="{{ $kelasInput }}"
                        >
                    </div>
                </div>

                <x-btn-primary class="w-full" loadingText="Mendaftarkan akun...">
                    Daftar sekarang
                </x-btn-primary>
            </form>

            <p class="mt-6 border-t border-[#E9F0EC] pt-5 text-center text-sm text-slate-600">
                Sudah punya akun?
                <a href="{{ route('masuk') }}" class="font-semibold text-emerald-800 hover:underline">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>
@endsection
