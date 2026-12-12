<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanPerubahan extends Model
{
    use HasFactory;

    protected $table = 'pengajuan_perubahan';

    protected $primaryKey = 'id_pengajuan';

    public const CREATED_AT = 'waktu_pengajuan';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_reservasi',
        'jenis',
        'tanggal_baru',
        'jam_mulai_baru',
        'jam_selesai_baru',
        'alasan',
        'status',
        'id_pemroses',
        'waktu_diproses',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_baru' => 'date',
            'waktu_pengajuan' => 'datetime',
            'waktu_diproses' => 'datetime',
        ];
    }

    public function reservasi(): BelongsTo
    {
        return $this->belongsTo(Reservasi::class, 'id_reservasi', 'id_reservasi');
    }

    public function pemroses(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pemroses', 'id_pengguna');
    }
}
