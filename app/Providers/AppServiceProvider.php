<?php

namespace App\Providers;

use App\Models\JamOperasional;
use App\Models\Lapangan;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Models\RincianReservasi;
use App\Services\OkupansiService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Laporan okupansi di-cache memakai nomor versi; setiap perubahan data
        // sumber menaikkan versi agar laporan berikutnya menghitung ulang.
        $segarkanLaporan = static fn () => OkupansiService::segarkanCache();

        foreach ([Reservasi::class, RincianReservasi::class, Pembayaran::class, JamOperasional::class, Lapangan::class] as $model) {
            $model::saved($segarkanLaporan);
            $model::deleted($segarkanLaporan);
        }
    }
}
