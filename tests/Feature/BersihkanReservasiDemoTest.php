<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Reservasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BersihkanReservasiDemoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_command_hanya_menghapus_reservasi_demo_dan_data_terkait(): void
    {
        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $pelanggan = Pelanggan::firstOrFail();
        $lapangan = Lapangan::firstOrFail();

        $dataDasar = [
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'lama_sewa' => 1,
            'total_biaya' => 100000,
            'nominal_dp' => 30000,
            'opsi_pembayaran' => 'dp',
            'status_reservasi' => 'dikonfirmasi',
            'id_pembuat' => $admin->id_pengguna,
        ];

        $demo = Reservasi::create(array_merge($dataDasar, ['kode_reservasi' => 'DEMO-001-A01']));
        $asli = Reservasi::create(array_merge($dataDasar, ['kode_reservasi' => 'FTC-261231-ABCD']));

        Pembayaran::create([
            'id_reservasi' => $demo->id_reservasi,
            'jenis' => 'dp',
            'metode' => 'qris',
            'jumlah' => 30000,
            'status_verifikasi' => 'disetujui',
        ]);

        $this->artisan('reservasi:bersihkan-demo', ['--force' => true])->assertSuccessful();

        $this->assertDatabaseMissing('reservasi', ['kode_reservasi' => 'DEMO-001-A01']);
        $this->assertDatabaseMissing('pembayaran', ['id_reservasi' => $demo->id_reservasi]);
        $this->assertDatabaseHas('reservasi', ['kode_reservasi' => 'FTC-261231-ABCD']);
        $this->assertSame(1, Reservasi::count());
    }
}
