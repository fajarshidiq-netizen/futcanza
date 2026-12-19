<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\Pembayaran;
use App\Models\Pelanggan;
use App\Models\Pengguna;
use App\Models\Reservasi;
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

    public function test_admin_dapat_membuat_reservasi_manual_tanpa_akun_ubah_jadwal_dan_tandai_tidak_hadir(): void
    {
        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $lapangan = Lapangan::firstOrFail();
        $besok = now()->addDay()->toDateString();

        // Buat reservasi manual pelanggan walk-in tanpa akun, langsung dikonfirmasi
        // dengan catatan pembayaran tunai otomatis (default opsi DP).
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
        $this->assertSame('dp', $reservasi->opsi_pembayaran);

        $pembayaran = Pembayaran::where('id_reservasi', $reservasi->id_reservasi)->firstOrFail();
        $this->assertSame('dp', $pembayaran->jenis);
        $this->assertSame('tunai', $pembayaran->metode);
        $this->assertSame('disetujui', $pembayaran->status_verifikasi);
        $this->assertSame($admin->id_pengguna, $pembayaran->id_pemverifikasi);
        $this->assertEquals(30000.00, (float) $pembayaran->jumlah);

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
        $this->assertCount(4, $reservasi->riwayatTransaksi);
        $this->assertSame('tidak_hadir', $reservasi->riwayatTransaksi->first()->status_sesudah);
    }

    public function test_admin_dapat_membuat_reservasi_manual_lunas_dengan_pembayaran_tunai(): void
    {
        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $lapangan = Lapangan::firstOrFail();
        $besok = now()->addDay()->toDateString();

        $this->actingAs($admin)->post('/admin/reservasi', [
            'tipe_pelanggan' => 'baru',
            'nama_pelanggan' => 'Tamu Lunas',
            'nomor_telepon' => '081900002222',
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '14:00',
            'lama_sewa' => 1,
            'status_awal' => 'dikonfirmasi',
            'opsi_pembayaran' => 'lunas',
        ])->assertRedirect();

        $pelanggan = Pelanggan::where('nama_pelanggan', 'Tamu Lunas')->firstOrFail();
        $reservasi = Reservasi::where('id_pelanggan', $pelanggan->id_pelanggan)->firstOrFail();

        $this->assertSame('dikonfirmasi', $reservasi->status_reservasi);
        $this->assertSame('lunas', $reservasi->opsi_pembayaran);
        $this->assertSame(0.0, $reservasi->sisaTagihan());

        $pembayaran = Pembayaran::where('id_reservasi', $reservasi->id_reservasi)->firstOrFail();
        $this->assertSame('lunas', $pembayaran->jenis);
        $this->assertSame('tunai', $pembayaran->metode);
        $this->assertSame('disetujui', $pembayaran->status_verifikasi);
        $this->assertEquals(100000.00, (float) $pembayaran->jumlah);
    }

    public function test_admin_dapat_membuat_reservasi_manual_menunggu_pembayaran_tanpa_pembayaran(): void
    {
        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $lapangan = Lapangan::firstOrFail();
        $besok = now()->addDay()->toDateString();

        $this->actingAs($admin)->post('/admin/reservasi', [
            'tipe_pelanggan' => 'baru',
            'nama_pelanggan' => 'Tamu Belum Bayar',
            'nomor_telepon' => '081900003333',
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '15:00',
            'lama_sewa' => 1,
            'status_awal' => 'menunggu_pembayaran',
            'opsi_pembayaran' => 'dp',
        ])->assertRedirect();

        $pelanggan = Pelanggan::where('nama_pelanggan', 'Tamu Belum Bayar')->firstOrFail();
        $reservasi = Reservasi::where('id_pelanggan', $pelanggan->id_pelanggan)->firstOrFail();

        $this->assertSame('menunggu_pembayaran', $reservasi->status_reservasi);
        $this->assertNull($reservasi->batas_waktu_bayar);
        $this->assertSame(0, Pembayaran::where('id_reservasi', $reservasi->id_reservasi)->count());
    }
}
