@extends('layouts.admin')

@section('title', 'Pengaturan Sistem | Futcanza')
@section('header', 'Pengaturan Parameter Sistem')

@section('content')
<div class="max-w-4xl space-y-5">
    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
        Parameter ini masih berupa rancangan dan perlu dikonfirmasi ke pengelola Telaga Futsal. Perubahan berlaku untuk reservasi dan pengajuan berikutnya, bukan transaksi yang sudah ada.
    </div>

    <form method="POST" action="{{ route('admin.pengaturan.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6">
            <h2 class="text-base font-bold text-[#0B241E]">Pembayaran DP</h2>
            <p class="mb-4 text-xs text-slate-500">Dipakai saat menghitung nominal DP reservasi baru. Pelanggan dapat memilih bayar DP atau lunas lewat QRIS.</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="persentase_dp" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Persentase DP (%)</label>
                    <input id="persentase_dp" name="persentase_dp" type="number" min="0" max="100" value="{{ old('persentase_dp', $pengaturan['persentase_dp']) }}" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Contoh: 30 berarti DP = 30% dari total biaya.</p>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-[#DCE7E1] bg-white p-6">
            <h2 class="text-base font-bold text-[#0B241E]">Pembatalan & Perubahan Jadwal</h2>
            <p class="mb-4 text-xs text-slate-500">Aturan ini membatasi kapan pelanggan masih boleh mengajukan pembatalan/perubahan.</p>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="batas_ajukan_perubahan_jam" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Batas Ajukan (jam sebelum main)</label>
                    <input id="batas_ajukan_perubahan_jam" name="batas_ajukan_perubahan_jam" type="number" min="0" max="168" value="{{ old('batas_ajukan_perubahan_jam', $pengaturan['batas_ajukan_perubahan_jam']) }}" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Contoh: 24 berarti pengajuan hanya bisa dilakukan minimal 24 jam sebelum jadwal main.</p>
                </div>
                <div>
                    <label for="ambang_sering_tidak_hadir" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Ambang Sering Tidak Hadir (kali)</label>
                    <input id="ambang_sering_tidak_hadir" name="ambang_sering_tidak_hadir" type="number" min="1" max="99" value="{{ old('ambang_sering_tidak_hadir', $pengaturan['ambang_sering_tidak_hadir']) }}" required class="mt-1.5 w-full rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                    <p class="mt-1 text-xs text-slate-500">Pelanggan otomatis ditandai sering tidak hadir bila jumlahnya mencapai ambang ini.</p>
                </div>
            </div>
        </div>

        <div class="flex gap-3">
            <x-btn-primary loadingText="Menyimpan...">Simpan Pengaturan</x-btn-primary>
            <x-btn-secondary href="{{ route('admin.dashboard') }}">Batal</x-btn-secondary>
        </div>
    </form>
</div>
@endsection
