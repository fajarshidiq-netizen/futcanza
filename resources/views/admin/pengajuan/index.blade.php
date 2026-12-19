@extends('layouts.admin')

@section('title', 'Pengajuan Pembatalan & Perubahan | Futcanza')
@section('header', 'Pengajuan Pembatalan & Perubahan Jadwal')

@section('content')
<div class="space-y-5">
    <div class="grid gap-4 sm:grid-cols-3">
        <a href="{{ route('admin.pengajuan.index', ['status' => 'menunggu']) }}" class="rounded-2xl border border-orange-200 bg-orange-50 p-5 hover:bg-orange-100">
            <div class="text-xs font-semibold uppercase tracking-wide text-orange-700">Menunggu Diproses</div>
            <div class="mt-2 text-3xl font-extrabold text-orange-900">{{ $ringkasan['menunggu'] }}</div>
        </a>
        <a href="{{ route('admin.pengajuan.index', ['status' => 'disetujui']) }}" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 hover:bg-emerald-100">
            <div class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Disetujui</div>
            <div class="mt-2 text-3xl font-extrabold text-emerald-900">{{ $ringkasan['disetujui'] }}</div>
        </a>
        <a href="{{ route('admin.pengajuan.index', ['status' => 'ditolak']) }}" class="rounded-2xl border border-rose-200 bg-rose-50 p-5 hover:bg-rose-100">
            <div class="text-xs font-semibold uppercase tracking-wide text-rose-700">Ditolak</div>
            <div class="mt-2 text-3xl font-extrabold text-rose-900">{{ $ringkasan['ditolak'] }}</div>
        </a>
    </div>

    <form method="GET" action="{{ route('admin.pengajuan.index') }}" class="rounded-2xl border border-[#DCE7E1] bg-white p-4 flex flex-wrap gap-3 items-end">
        <div>
            <label for="status" class="block text-xs font-semibold text-slate-500">Status</label>
            <select id="status" name="status" class="mt-1 rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                <option value="" @selected($status === '')>Semua Status</option>
                <option value="menunggu" @selected($status === 'menunggu')>Menunggu</option>
                <option value="disetujui" @selected($status === 'disetujui')>Disetujui</option>
                <option value="ditolak" @selected($status === 'ditolak')>Ditolak</option>
            </select>
        </div>
        <div>
            <label for="jenis" class="block text-xs font-semibold text-slate-500">Jenis Pengajuan</label>
            <select id="jenis" name="jenis" class="mt-1 rounded-lg border border-[#C9D8D1] px-3 py-2 text-sm">
                <option value="" @selected($jenis === '')>Semua Jenis</option>
                <option value="pembatalan" @selected($jenis === 'pembatalan')>Pembatalan</option>
                <option value="perubahan_jadwal" @selected($jenis === 'perubahan_jadwal')>Perubahan Jadwal</option>
            </select>
        </div>
        <x-btn-primary loadingText="Memfilter...">Filter</x-btn-primary>
        <x-btn-secondary href="{{ route('admin.pengajuan.index') }}">Reset</x-btn-secondary>
    </form>

    <div class="grid gap-4 xl:grid-cols-2">
        @forelse ($daftarPengajuan as $item)
            <div class="rounded-2xl border border-[#DCE7E1] bg-white p-5 space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <a href="{{ route('admin.reservasi.show', $item->reservasi) }}" class="font-mono text-sm font-bold text-emerald-700 hover:underline">
                            {{ $item->reservasi?->kode_reservasi ?? '-' }}
                        </a>
                        <div class="text-sm font-semibold text-[#0B241E]">{{ $item->reservasi?->pelanggan?->nama_pelanggan ?? '-' }}</div>
                        <div class="text-xs text-slate-500">
                            {{ $item->reservasi?->lapangan?->nama_lapangan }} &middot;
                            {{ \App\Support\Format::tanggalHari($item->reservasi?->tanggal_main) }}
                            {{ \App\Support\Format::jam($item->reservasi?->jam_mulai) }}–{{ \App\Support\Format::jam($item->reservasi?->jam_selesai) }}
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-1">
                        <x-status-badge :status="$item->status" />
                        <span class="text-[11px] text-slate-400">{{ \App\Support\Format::tanggalWaktu($item->waktu_pengajuan) }}</span>
                    </div>
                </div>

                <div class="rounded-xl bg-[#F7FAF8] p-3 text-sm">
                    <div class="flex items-center gap-2">
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-bold uppercase tracking-wide {{ $item->jenis === 'pembatalan' ? 'bg-rose-100 text-rose-700' : 'bg-blue-100 text-blue-700' }}">
                            {{ $item->jenis === 'pembatalan' ? 'Pembatalan' : 'Perubahan Jadwal' }}
                        </span>
                    </div>
                    @if ($item->jenis === 'perubahan_jadwal')
                        <div class="mt-2 text-xs text-slate-600">
                            Jadwal baru:
                            <strong class="text-[#0B241E]">{{ \App\Support\Format::tanggalHari($item->tanggal_baru) }}</strong>
                            &middot;
                            <strong class="text-[#0B241E]">{{ \App\Support\Format::jam($item->jam_mulai_baru) }}–{{ \App\Support\Format::jam($item->jam_selesai_baru) }}</strong>
                        </div>
                    @endif
                    <div class="mt-2 text-slate-700">
                        <span class="text-xs font-semibold text-slate-500">Alasan pelanggan:</span>
                        {{ $item->alasan }}
                    </div>
                </div>

                @if ($item->status === 'menunggu')
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <form method="POST" action="{{ route('admin.pengajuan.setujui', $item) }}" data-confirm="Setujui pengajuan {{ $item->jenis === 'pembatalan' ? 'pembatalan' : 'perubahan jadwal' }} ini?" class="sm:w-1/2">
                            @csrf
                            <x-btn-primary class="w-full" loadingText="Memproses...">Setujui</x-btn-primary>
                        </form>
                        <details class="sm:w-1/2">
                            <summary class="cursor-pointer rounded-lg border border-rose-200 bg-rose-50 px-3 py-2.5 text-center text-sm font-semibold text-rose-700 hover:bg-rose-100">Tolak</summary>
                            <form method="POST" action="{{ route('admin.pengajuan.tolak', $item) }}" class="mt-2 space-y-2 rounded-lg border border-rose-200 bg-rose-50 p-2">
                                @csrf
                                <textarea name="alasan_penolakan" rows="2" required placeholder="Alasan penolakan wajib diisi..." class="w-full rounded-md border border-rose-300 px-2 py-1.5 text-xs"></textarea>
                                <x-btn-danger class="w-full" loadingText="Menolak...">Kirim Penolakan</x-btn-danger>
                            </form>
                        </details>
                    </div>
                    @if ($item->jenis === 'perubahan_jadwal')
                        <p class="text-[11px] text-amber-700">Sistem akan memeriksa bentrok jadwal baru sebelum menyetujui. Bila bentrok, persetujuan dibatalkan.</p>
                    @endif
                @else
                    <div class="text-xs text-slate-500">
                        Diproses oleh: {{ $item->pemroses?->nama ?? '-' }}
                        @if ($item->waktu_diproses)
                            &middot; {{ \App\Support\Format::tanggalWaktu($item->waktu_diproses) }}
                        @endif
                    </div>
                @endif
            </div>
        @empty
            <div class="xl:col-span-2 rounded-2xl border border-dashed border-[#C9D8D1] bg-white p-10 text-center text-sm text-slate-500">
                Tidak ada pengajuan pada filter ini.
            </div>
        @endforelse
    </div>

    <div>{{ $daftarPengajuan->links() }}</div>
</div>
@endsection
