<?php

namespace App\Policies;

use App\Models\Pengguna;
use App\Models\Reservasi;

class ReservasiPolicy
{
    public function view(Pengguna $pengguna, Reservasi $reservasi): bool
    {
        if ($pengguna->adalahAdmin()) {
            return true;
        }

        return $pengguna->adalahPelanggan()
            && $reservasi->pelanggan !== null
            && (int) $reservasi->pelanggan->id_pengguna === (int) $pengguna->id_pengguna;
    }
}
