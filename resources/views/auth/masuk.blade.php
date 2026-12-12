@extends('layouts.app')

@section('title', 'Masuk — Futcanza')

@section('content')
<div class="mx-auto max-w-md px-4 py-10 sm:py-14">
    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
        <div class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-slate-900">Masuk ke Futcanza</h1>
            <p class="mt-1 text-sm text-slate-500">Masuk untuk memesan lapangan dan memantau status reservasi Anda.</p>
        </div>

        <form method="POST" action="{{ route('masuk.proses') }}" class="space-y-4">
            @csrf

            <div>
                <label for="email" class="block text-sm font-medium text-slate-700">Alamat Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    placeholder="nama@email.com"
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                @error('email')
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
                    placeholder="••••••••"
                    class="mt-1.5 w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200"
                >
                @error('kata_sandi')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="ingat_saya" value="1" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                <span>Ingat saya</span>
            </label>

            <x-btn-primary class="w-full" loadingText="Memverifikasi...">
                Masuk
            </x-btn-primary>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Belum punya akun?
            <a href="{{ route('daftar') }}" class="font-semibold text-emerald-700 hover:underline">Daftar sekarang</a>
        </p>
    </div>
</div>
@endsection
