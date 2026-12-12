@props(['status', 'ukuran' => 'sm'])

@php
    $peta = [
        // Status Slot Jadwal
        'tersedia' => [
            'label' => 'Tersedia',
            'kelas' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'titik' => 'bg-emerald-500',
        ],
        'terisi' => [
            'label' => 'Terisi',
            'kelas' => 'bg-rose-100 text-rose-800 border-rose-200',
            'titik' => 'bg-rose-500',
        ],
        'tutup' => [
            'label' => 'Tutup',
            'kelas' => 'bg-slate-700 text-white border-slate-800',
            'titik' => 'bg-slate-300',
        ],
        'diblokir' => [
            'label' => 'Diblokir',
            'kelas' => 'bg-slate-700 text-white border-slate-800',
            'titik' => 'bg-slate-300',
        ],
        'dipilih' => [
            'label' => 'Dipilih',
            'kelas' => 'bg-blue-600 text-white border-blue-700',
            'titik' => 'bg-blue-200',
        ],

        // Status Reservasi
        'menunggu_pembayaran' => [
            'label' => 'Menunggu Pembayaran',
            'kelas' => 'bg-amber-100 text-amber-900 border-amber-300',
            'titik' => 'bg-amber-500',
        ],
        'menunggu_verifikasi' => [
            'label' => 'Menunggu Verifikasi',
            'kelas' => 'bg-orange-100 text-orange-900 border-orange-300',
            'titik' => 'bg-orange-500',
        ],
        'dikonfirmasi' => [
            'label' => 'Dikonfirmasi',
            'kelas' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'titik' => 'bg-emerald-500',
        ],
        'selesai' => [
            'label' => 'Selesai',
            'kelas' => 'bg-slate-200 text-slate-700 border-slate-300',
            'titik' => 'bg-slate-500',
        ],
        'dibatalkan' => [
            'label' => 'Dibatalkan',
            'kelas' => 'bg-rose-100 text-rose-800 border-rose-300',
            'titik' => 'bg-rose-500',
        ],
        'tidak_hadir' => [
            'label' => 'Tidak Hadir',
            'kelas' => 'bg-rose-100 text-rose-800 border-rose-300',
            'titik' => 'bg-rose-600',
        ],

        // Status Lapangan
        'aktif' => [
            'label' => 'Aktif',
            'kelas' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
            'titik' => 'bg-emerald-500',
        ],
        'nonaktif' => [
            'label' => 'Nonaktif',
            'kelas' => 'bg-slate-200 text-slate-700 border-slate-300',
            'titik' => 'bg-slate-500',
        ],
    ];

    $item = $peta[$status] ?? [
        'label' => ucfirst(str_replace('_', ' ', (string) $status)),
        'kelas' => 'bg-slate-100 text-slate-700 border-slate-200',
        'titik' => 'bg-slate-400',
    ];

    $pad = $ukuran === 'md' ? 'px-3 py-1 text-xs' : 'px-2.5 py-0.5 text-xs';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border font-semibold {$pad} {$item['kelas']}"]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $item['titik'] }}"></span>
    {{ $item['label'] }}
</span>
