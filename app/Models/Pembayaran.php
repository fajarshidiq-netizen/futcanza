<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $primaryKey = 'id_pembayaran';

    public const CREATED_AT = 'waktu_bayar';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_reservasi',
        'jenis',
        'metode',
        'jumlah',
        'bukti_pembayaran',
        'midtrans_order_id',
        'midtrans_token',
        'midtrans_redirect_url',
        'status_verifikasi',
        'alasan_penolakan',
        'id_pemverifikasi',
        'waktu_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'waktu_bayar' => 'datetime',
            'waktu_verifikasi' => 'datetime',
        ];
    }

    public function reservasi(): BelongsTo
    {
        return $this->belongsTo(Reservasi::class, 'id_reservasi', 'id_reservasi');
    }

    public function pemverifikasi(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pemverifikasi', 'id_pengguna');
    }
}
