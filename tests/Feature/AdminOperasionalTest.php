<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Pengguna;
use App\Models\Reservasi;
use App\Models\SlotTerblokir;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOperasionalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_dapat_menambah_mengubah_dan_menonaktifkan_lapangan(): void
    {
        $admin = Pengguna::where('peran', 'admin')->firstOrFail();

        $this->actingAs($admin)->post('/admin/lapangan', [
            'nama_lapangan' => 'Lapangan D - Outdoor',
            'deskripsi' => 'Lapangan tambahan',
            'status' => 'aktif',
        ])->assertRedirect(route('admin.lapangan.index'));

        $lapangan = Lapangan::where('nama_lapangan', 'Lapangan D - Outdoor')->firstOrFail();
        $this->assertCount(7, $lapangan->jamOperasional);

        $this->actingAs($admin)->patch("/admin/lapangan/{$lapangan->id_lapangan}/status")
            ->assertRedirect();

        $this->assertSame('nonaktif', $lapangan->fresh()->status);
    }

    public function test_admin_tidak_dapat_memblokir_slot_yang_sudah_punya_reservasi_aktif(): void
    {
        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $budi = Pengguna::where('email', 'budi@futcanza.test')->firstOrFail();
        $lapangan = Lapangan::firstOrFail();
        $besok = now()->addDay()->toDateString();

        $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '14:00',
            'lama_sewa' => 2,
        ]);

        // Coba blokir 15:00-17:00 yang beririsan
        $response = $this->actingAs($admin)->post('/admin/blokir-slot', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal' => $besok,
            'jam_mulai' => '15:00',
            'jam_selesai' => '17:00',
            'alasan' => 'Perawatan lampu',
        ]);

        $response->assertSessionHas('galat');
        $this->assertSame(0, SlotTerblokir::count());

        // Blokir slot yang kosong berhasil
        $this->actingAs($admin)->post('/admin/blokir-slot', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal' => $besok,
            'jam_mulai' => '09:00',
            'jam_selesai' => '11:00',
            'alasan' => 'Perawatan jaring',
        ])->assertRedirect(route('admin.blokir-slot.index'));

        $this->assertSame(1, SlotTerblokir::count());

        // Pelanggan tidak dapat memesan slot yang diblokir
        $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '10:00',
            'lama_sewa' => 1,
        ])->assertSessionHas('galat');
    }

    public function test_admin_dapat_membuat_reservasi_manual_tanpa_akun_ubah_jadwal_dan_tandai_tidak_hadir(): void
    {
        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $lapangan = Lapangan::firstOrFail();
        $besok = now()->addDay()->toDateString();

        // Buat reservasi manual pelanggan walk-in tanpa akun
        $this->actingAs($admin)->post('/admin/reservasi', [
            'tipe_pelanggan' => 'baru',
            'nama_pelanggan' => 'Tamu Telepon',
            'nomor_telepon' => '081900001111',
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '12:00',
            'lama_sewa' => 1,
            'status_awal' => 'dikonfirmasi',
        ])->assertRedirect();

        $pelanggan = Pelanggan::where('nama_pelanggan', 'Tamu Telepon')->firstOrFail();
        $this->assertNull($pelanggan->id_pengguna);

        $reservasi = Reservasi::where('id_pelanggan', $pelanggan->id_pelanggan)->firstOrFail();
        $this->assertSame('dikonfirmasi', $reservasi->status_reservasi);

        // Ubah jadwal ke jam sibuk
        $this->actingAs($admin)->post("/admin/reservasi/{$reservasi->kode_reservasi}/jadwal", [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '18:00',
            'lama_sewa' => 1,
            'alasan' => 'Pelanggan minta pindah malam',
        ])->assertRedirect();

        $reservasi->refresh();
        $this->assertSame('18:00:00', $reservasi->jam_mulai);
        $this->assertEquals(150000.00, (float) $reservasi->total_biaya);

        // Tandai tidak hadir -> jumlah_tidak_hadir bertambah
        $this->actingAs($admin)->post("/admin/reservasi/{$reservasi->kode_reservasi}/tandai", [
            'status_baru' => 'tidak_hadir',
        ])->assertRedirect();

        $this->assertSame('tidak_hadir', $reservasi->fresh()->status_reservasi);
        $this->assertSame(1, $pelanggan->fresh()->jumlah_tidak_hadir);
        $this->assertCount(3, $reservasi->riwayatTransaksi);
    }
}
