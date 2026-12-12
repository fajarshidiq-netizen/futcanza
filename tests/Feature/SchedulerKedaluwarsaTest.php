<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\Pengguna;
use App\Models\Reservasi;
use App\Models\RiwayatTransaksi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchedulerKedaluwarsaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_scheduler_membatalkan_reservasi_kedaluwarsa_dan_membuka_slot_kembali(): void
    {
        $lapangan = Lapangan::firstOrFail();
        $budi = Pengguna::where('email', 'budi@futcanza.test')->firstOrFail();
        $siti = Pengguna::where('email', 'siti@futcanza.test')->firstOrFail();
        $besok = now()->addDay()->toDateString();

        $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '19:00',
            'lama_sewa' => 1,
        ]);

        $reservasi = Reservasi::firstOrFail();

        // Simulasikan batas waktu bayar sudah lewat
        $reservasi->update([
            'batas_waktu_bayar' => now()->subMinutes(5),
        ]);

        $this->artisan('reservasi:batalkan-kedaluwarsa')
            ->assertExitCode(0);

        $reservasi->refresh();
        $this->assertSame('dibatalkan', $reservasi->status_reservasi);

        // Pastikan tercatat di riwayat_transaksi dengan id_pengguna = NULL
        $riwayatOtomatis = RiwayatTransaksi::where('id_reservasi', $reservasi->id_reservasi)
            ->where('status_sesudah', 'dibatalkan')
            ->first();

        $this->assertNotNull($riwayatOtomatis);
        $this->assertNull($riwayatOtomatis->id_pengguna);

        // Slot terbuka lagi sehingga Siti dapat memesan jam yang sama
        $this->actingAs($siti)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '19:00',
            'lama_sewa' => 1,
        ])->assertRedirect();

        $this->assertSame(2, Reservasi::count());
        $this->assertSame(1, Reservasi::statusAktif()->count());
    }
}
