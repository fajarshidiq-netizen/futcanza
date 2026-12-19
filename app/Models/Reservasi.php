<?php

namespace App\Models;

use App\Support\Format;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Reservasi extends Model
{
    use HasFactory;

    protected $table = 'reservasi';

    protected $primaryKey = 'id_reservasi';

    public const CREATED_AT = 'waktu_dibuat';

    public const UPDATED_AT = null;

    public const STATUS_AKTIF = [
        'menunggu_pembayaran',
        'menunggu_verifikasi',
        'dikonfirmasi',
    ];

    public const DAFTAR_STATUS = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'dikonfirmasi' => 'Dikonfirmasi',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
        'tidak_hadir' => 'Tidak Hadir',
    ];

    protected $fillable = [
        'kode_reservasi',
        'id_pelanggan',
        'id_lapangan',
        'tanggal_main',
        'jam_mulai',
        'jam_selesai',
        'lama_sewa',
        'total_biaya',
        'nominal_dp',
        'opsi_pembayaran',
        'batas_waktu_bayar',
        'status_reservasi',
        'id_pembuat',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_main' => 'date',
            'lama_sewa' => 'integer',
            'total_biaya' => 'decimal:2',
            'nominal_dp' => 'decimal:2',
            'batas_waktu_bayar' => 'datetime',
            'waktu_dibuat' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'kode_reservasi';
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'id_pelanggan', 'id_pelanggan');
    }

    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'id_lapangan', 'id_lapangan');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pembuat', 'id_pengguna');
    }

    public function rincian(): HasMany
    {
        return $this->hasMany(RincianReservasi::class, 'id_reservasi', 'id_reservasi')->orderBy('jam_mulai');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_reservasi', 'id_reservasi')->orderByDesc('waktu_bayar');
    }

    public function pengajuanPerubahan(): HasMany
    {
        return $this->hasMany(PengajuanPerubahan::class, 'id_reservasi', 'id_reservasi')->orderByDesc('waktu_pengajuan');
    }

    public function riwayatTransaksi(): HasMany
    {
        return $this->hasMany(RiwayatTransaksi::class, 'id_reservasi', 'id_reservasi')->orderByDesc('waktu_perubahan')->orderByDesc('id_riwayat');
    }

    public function scopeStatusAktif($query)
    {
        return $query->whereIn('status_reservasi', self::STATUS_AKTIF);
    }

    public function labelStatus(): string
    {
        return self::DAFTAR_STATUS[$this->status_reservasi] ?? $this->status_reservasi;
    }

    public function sisaPembayaran(): float
    {
        return max(0, (float) $this->total_biaya - (float) $this->nominal_dp);
    }

    public function totalPembayaranDisetujui(): float
    {
        return (float) $this->pembayaran()
            ->where('status_verifikasi', 'disetujui')
            ->sum('jumlah');
    }

    public function sisaTagihan(): float
    {
        return max(0, (float) $this->total_biaya - $this->totalPembayaranDisetujui());
    }

    public function statusPembayaranLabel(): string
    {
        return match (true) {
            $this->status_reservasi === 'dibatalkan' => 'Dibatalkan',
            $this->totalPembayaranDisetujui() <= 0 => 'Belum ada pembayaran',
            $this->sisaTagihan() <= 0 => 'Lunas',
            default => 'DP dibayar, sisa pelunasan ' . Format::rupiah($this->sisaTagihan()),
        };
    }
}
