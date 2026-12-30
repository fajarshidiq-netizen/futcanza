<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\Pengguna;
use App\Models\Reservasi;
use App\Services\JadwalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class JadwalDanReservasiPelangganTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_halaman_publik_dapat_diakses_tanpa_login_dan_filter_bekerja(): void
    {
        $lapangan = Lapangan::firstOrFail();
        $besok = now()->addDay()->toDateString();

        $this->get('/')
            ->assertOk()
            ->assertSee('Telaga Futsal');

        $this->get("/lapangan?tanggal={$besok}&nama=Sintetis&kategori_jam=sibuk")
            ->assertOk()
            ->assertSee('Lapangan A - Sintetis');

        $this->get("/lapangan/{$lapangan->id_lapangan}/jadwal?tanggal={$besok}")
            ->assertOk()
            ->assertSee($lapangan->nama_lapangan)
            ->assertSee('08:00');
    }

    public function test_tamu_memilih_slot_diarahkan_ke_masuk_lalu_kembali_ke_ringkasan_setelah_login(): void
    {
        $lapangan = Lapangan::firstOrFail();
        $pelanggan = Pengguna::where('email', 'budi@futcanza.test')->firstOrFail();
        $besok = now()->addDay()->toDateString();

        $response = $this->post('/lapangan/siapkan-pemesanan', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '10:00',
            'lama_sewa' => 2,
        ]);

        $response->assertRedirect(route('masuk'));

        $loginResponse = $this->post('/masuk', [
            'email' => $pelanggan->email,
            'kata_sandi' => 'password',
        ]);

        $loginResponse->assertRedirect(route('pelanggan.reservasi.ringkasan'));

        $this->get(route('pelanggan.reservasi.ringkasan'))
            ->assertOk()
            ->assertSee($lapangan->nama_lapangan)
            ->assertSee('10:00');
    }

    public function test_reservasi_melintasi_batas_jam_biasa_ke_jam_sibuk_dihitung_per_jam(): void
    {
        $lapangan = Lapangan::where('nama_lapangan', 'Lapangan A - Sintetis')->firstOrFail();
        $budi = Pengguna::where('email', 'budi@futcanza.test')->firstOrFail();
        $besok = now()->addDay()->toDateString();

        // 16:00-17:00 (biasa = 100.000) + 17:00-18:00 (sibuk = 150.000) => total 250.000, DP 30% = 75.000
        $response = $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '16:00',
            'lama_sewa' => 2,
        ]);

        $reservasi = Reservasi::with('rincian', 'riwayatTransaksi')->first();
        $this->assertNotNull($reservasi);
        $pembayaran = \App\Models\Pembayaran::firstOrFail();
        $response->assertRedirect(route('pelanggan.pembayaran.qris', $pembayaran));

        $this->assertSame('menunggu_pembayaran', $reservasi->status_reservasi);
        $this->assertSame('dp', $reservasi->opsi_pembayaran);
        $this->assertNull($reservasi->batas_waktu_bayar);
        $this->assertEquals(250000.00, (float) $reservasi->total_biaya);
        $this->assertEquals(75000.00, (float) $reservasi->nominal_dp);
        $this->assertCount(2, $reservasi->rincian);
        $this->assertSame('biasa', $reservasi->rincian[0]->kategori_jam);
        $this->assertSame('sibuk', $reservasi->rincian[1]->kategori_jam);
        $this->assertCount(1, $reservasi->riwayatTransaksi);
        $this->assertNull($reservasi->riwayatTransaksi[0]->status_sebelum);
        $this->assertSame('menunggu_pembayaran', $reservasi->riwayatTransaksi[0]->status_sesudah);

        $this->assertSame('qris', $pembayaran->metode);
        $this->assertSame('menunggu', $pembayaran->status_verifikasi);
        $this->assertEquals(75000.00, (float) $pembayaran->jumlah);

        // Detail reservasi tampilkan nominal DP dan tombol lanjut pembayaran QRIS
        $this->actingAs($budi)->get(route('pelanggan.reservasi.show', $reservasi))
            ->assertOk()
            ->assertSee($reservasi->kode_reservasi)
            ->assertSee('Rp 75.000')
            ->assertSee('Lanjutkan Pembayaran QRIS')
            ->assertDontSee('1234567890');
    }

    public function test_dua_permintaan_pada_slot_sama_hanya_satu_yang_berhasil(): void
    {
        $lapangan = Lapangan::firstOrFail();
        $budi = Pengguna::where('email', 'budi@futcanza.test')->firstOrFail();
        $siti = Pengguna::where('email', 'siti@futcanza.test')->firstOrFail();
        $besok = now()->addDay()->toDateString();

        $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '18:00',
            'lama_sewa' => 2,
        ])->assertRedirect();

        // Siti mencoba memesan jam yang beririsan (19:00-20:00)
        $responseKedua = $this->actingAs($siti)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '19:00',
            'lama_sewa' => 1,
        ]);

        $responseKedua->assertSessionHas('galat');
        $this->assertSame(1, Reservasi::count());
    }

    public function test_slot_hari_ini_yang_sudah_lewat_tidak_bisa_dipilih_dan_ditolak_server(): void
    {
        // Bekukan waktu di jam 12:00 WIB.
        Carbon::setTestNow(Carbon::parse('2026-01-15 12:00:00', 'Asia/Jakarta'));

        $lapangan = Lapangan::where('nama_lapangan', 'Lapangan A - Sintetis')->firstOrFail();
        $budi = Pengguna::where('email', 'budi@futcanza.test')->firstOrFail();
        $hariIni = '2026-01-15';
        $besok = '2026-01-16';

        $jadwalHariIni = app(JadwalService::class)->generateSlotHarian($lapangan, $hariIni);
        $slot11 = collect($jadwalHariIni['slots'])->firstWhere('jam_mulai', '11:00');
        $slot13 = collect($jadwalHariIni['slots'])->firstWhere('jam_mulai', '13:00');

        $this->assertNotNull($slot11);
        $this->assertSame('tutup', $slot11['status']);
        $this->assertFalse($slot11['bisa_dipilih']);

        $this->assertNotNull($slot13);
        $this->assertSame('tersedia', $slot13['status']);
        $this->assertTrue($slot13['bisa_dipilih']);

        // Jam 11:00 hari ini harus ditolak walau dikirim langsung lewat POST.
        $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $hariIni,
            'jam_mulai' => '11:00',
            'lama_sewa' => 1,
        ])->assertSessionHas('galat');

        $this->assertSame(0, Reservasi::count());

        // Tamu yang mencoba menyiapkan pemesanan jam yang sudah lewat juga ditolak.
        $this->post('/lapangan/siapkan-pemesanan', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $hariIni,
            'jam_mulai' => '11:00',
            'lama_sewa' => 1,
        ])->assertSessionHas('galat');
        $this->assertNull(session('reservasi_tertunda'));

        // Jam yang belum lewat hari ini tetap bisa dipesan.
        $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $hariIni,
            'jam_mulai' => '13:00',
            'lama_sewa' => 1,
        ])->assertRedirect();

        $this->assertSame(1, Reservasi::count());

        // Besok semua jam operasional tetap tersedia, termasuk jam 11:00.
        $jadwalBesok = app(JadwalService::class)->generateSlotHarian($lapangan, $besok);
        $slot11Besok = collect($jadwalBesok['slots'])->firstWhere('jam_mulai', '11:00');
        $this->assertNotNull($slot11Besok);
        $this->assertTrue($slot11Besok['bisa_dipilih']);
    }

    public function test_pelanggan_a_tidak_bisa_membuka_reservasi_pelanggan_b(): void
    {
        $lapangan = Lapangan::firstOrFail();
        $budi = Pengguna::where('email', 'budi@futcanza.test')->firstOrFail();
        $siti = Pengguna::where('email', 'siti@futcanza.test')->firstOrFail();
        $besok = now()->addDay()->toDateString();

        $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $besok,
            'jam_mulai' => '10:00',
            'lama_sewa' => 1,
        ]);

        $reservasiBudi = Reservasi::firstOrFail();

        $this->actingAs($siti)
            ->get(route('pelanggan.reservasi.show', $reservasiBudi))
            ->assertForbidden();
    }
}
