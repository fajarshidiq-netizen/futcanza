<?php

namespace App\Console\Commands;

use App\Models\Pembayaran;
use App\Models\PengajuanPerubahan;
use App\Models\Reservasi;
use App\Models\RiwayatTransaksi;
use App\Models\RincianReservasi;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BersihkanReservasiDemo extends Command
{
    protected $signature = 'reservasi:bersihkan-demo {--force : Hapus tanpa meminta konfirmasi}';

    protected $description = 'Menghapus reservasi demo (kode DEMO-) beserta pembayaran, rincian, pengajuan, dan riwayatnya';

    public function handle(): int
    {
        $jumlah = Reservasi::where('kode_reservasi', 'like', 'DEMO-%')->count();

        if ($jumlah === 0) {
            $this->info('Tidak ada reservasi demo yang perlu dihapus.');

            return self::SUCCESS;
        }

        if (! $this->option('force')
            && ! $this->confirm("Hapus {$jumlah} reservasi demo berawalan DEMO- beserta seluruh data terkait?")) {
            $this->warn('Dibatalkan. Tidak ada data yang dihapus.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($jumlah) {
            $ids = Reservasi::where('kode_reservasi', 'like', 'DEMO-%')
                ->pluck('id_reservasi')
                ->all();

            foreach (array_chunk($ids, 500) as $chunk) {
                // Pembayaran memakai ON DELETE RESTRICT, jadi harus dihapus lebih dulu.
                Pembayaran::whereIn('id_reservasi', $chunk)->delete();
                PengajuanPerubahan::whereIn('id_reservasi', $chunk)->delete();
                RiwayatTransaksi::whereIn('id_reservasi', $chunk)->delete();
                RincianReservasi::whereIn('id_reservasi', $chunk)->delete();
                Reservasi::whereIn('id_reservasi', $chunk)->delete();
            }
        });

        $this->info("{$jumlah} reservasi demo berhasil dihapus. Reservasi pelanggan asli tidak disentuh.");

        return self::SUCCESS;
    }
}
