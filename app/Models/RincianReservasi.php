<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RincianReservasi extends Model
{
    use HasFactory;

    protected $table = 'rincian_reservasi';

    protected $primaryKey = 'id_rincian';

    public $timestamps = false;

    protected $fillable = [
        'id_reservasi',
        'jam_mulai',
        'kategori_jam',
        'tarif_diterapkan',
    ];

    protected function casts(): array
    {
        return [
            'tarif_diterapkan' => 'decimal:2',
        ];
    }

    public function reservasi(): BelongsTo
    {
        return $this->belongsTo(Reservasi::class, 'id_reservasi', 'id_reservasi');
    }
}
