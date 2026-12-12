<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pengaturan extends Model
{
    use HasFactory;

    protected $table = 'pengaturan';

    protected $primaryKey = 'id_pengaturan';

    public $timestamps = false;

    protected $fillable = [
        'kunci',
        'nilai',
    ];

    public static function ambil(string $kunci, mixed $default = null): mixed
    {
        $item = static::where('kunci', $kunci)->first();

        return $item ? $item->nilai : $default;
    }

    public static function simpan(string $kunci, mixed $nilai): void
    {
        static::updateOrCreate(
            ['kunci' => $kunci],
            ['nilai' => (string) $nilai]
        );
    }
}
