<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Pengguna extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'pengguna';

    protected $primaryKey = 'id_pengguna';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = null;

    protected $fillable = [
        'nama',
        'email',
        'kata_sandi_hash',
        'peran',
        'status_akun',
    ];

    protected $hidden = [
        'kata_sandi_hash',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'dibuat_pada' => 'datetime',
            'kata_sandi_hash' => 'hashed',
        ];
    }

    /**
     * Kembalikan nama kolom password sesuai skema tabel pengguna.
     */
    public function getAuthPasswordName(): string
    {
        return 'kata_sandi_hash';
    }

    /**
     * Kembalikan hash kata sandi untuk autentikasi Laravel.
     */
    public function getAuthPassword(): string
    {
        return $this->kata_sandi_hash;
    }

    public function pelanggan(): HasOne
    {
        return $this->hasOne(Pelanggan::class, 'id_pengguna', 'id_pengguna');
    }

    public function reservasiDibuat(): HasMany
    {
        return $this->hasMany(Reservasi::class, 'id_pembuat', 'id_pengguna');
    }

    public function slotDiblokir(): HasMany
    {
        return $this->hasMany(SlotTerblokir::class, 'id_pengguna', 'id_pengguna');
    }

    public function pembayaranDiverifikasi(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'id_pemverifikasi', 'id_pengguna');
    }

    public function pengajuanDiproses(): HasMany
    {
        return $this->hasMany(PengajuanPerubahan::class, 'id_pemroses', 'id_pengguna');
    }

    public function riwayatTransaksi(): HasMany
    {
        return $this->hasMany(RiwayatTransaksi::class, 'id_pengguna', 'id_pengguna');
    }

    public function adalahAdmin(): bool
    {
        return $this->peran === 'admin';
    }

    public function adalahPelanggan(): bool
    {
        return $this->peran === 'pelanggan';
    }

    public function adalahPemilik(): bool
    {
        return $this->peran === 'pemilik';
    }
}
