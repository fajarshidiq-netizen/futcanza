<?php

namespace App\Console\Commands;

use App\Models\Reservasi;
use App\Models\RiwayatTransaksi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BatalkanReservasiKedaluwarsa extends Command
{
    protected $signature = 'reservasi:batalkan-kedaluwarsa';

    protected $description = 'Membatalkan otomatis reservasi yang melewati batas waktu pembayaran';

    public function handle(): int
    {
        $kandidatIds = Reservasi::whereIn('status_reservasi', ['menunggu_pembayaran', 'menunggu_verifikasi'])
            ->where('batas_waktu_bayar', '<', now())
            ->pluck('id_reservasi');

        $jumlahDibatalkan = 0;

        foreach ($kandidatIds as $idReservasi) {
            DB::transaction(function () use ($idReservasi, &$jumlahDibatalkan) {
                $reservasi = Reservasi::where('id_reservasi', $idReservasi)
                    ->lockForUpdate()
                    ->first();

                if (! $reservasi) {
                    return;
                }

                if (! in_array($reservasi->status_reservasi, ['menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
                    return;
                }

                if ($reservasi->batas_waktu_bayar >= now()) {
                    return;
                }

                $statusSebelum = $reservasi->status_reservasi;
                $reservasi->status_reservasi = 'dibatalkan';
                $reservasi->save();

                RiwayatTransaksi::create([
                    'id_reservasi' => $reservasi->id_reservasi,
                    'id_pengguna' => null,
                    'status_sebelum' => $statusSebelum,
                    'status_sesudah' => 'dibatalkan',
                    'keterangan' => 'Dibatalkan otomatis karena melewati batas waktu pembayaran',
                    'waktu_perubahan' => now(),
                ]);

                $jumlahDibatalkan++;
            });
        }

        $this->info("Selesai membatalkan {$jumlahDibatalkan} reservasi kedaluwarsa.");

        return self::SUCCESS;
    }
}
