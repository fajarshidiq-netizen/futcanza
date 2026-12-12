<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lapangan extends Model
{
    use HasFactory;

    protected $table = 'lapangan';

    protected $primaryKey = 'id_lapangan';

    public $timestamps = false;

    protected $fillable = [
        'nama_lapangan',
        'deskripsi',
        'foto',
        'status',
    ];

    public function jamOperasional(): HasMany
    {
        return $this->hasMany(JamOperasional::class, 'id_lapangan', 'id_lapangan');
    }

    public function tarif(): HasMany
    {
        return $this->hasMany(Tarif::class, 'id_lapangan', 'id_lapangan');
    }

    public function slotTerblokir(): HasMany
    {
        return $this->hasMany(SlotTerblokir::class, 'id_lapangan', 'id_lapangan');
    }

    public function reservasi(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'id_lapangan', 'id_lapangan');
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'aktif');
    }

    public function urlFoto(): ?string
    {
        return $this->foto ? asset('storage/' . ltrim($this->foto, '/')) : null;
    }
}
