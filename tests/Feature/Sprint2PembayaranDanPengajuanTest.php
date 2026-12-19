<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PengajuanPerubahan;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Reservasi;
use App\Services\ReservasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Sprint2PembayaranDanPengajuanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pelanggan_memesan_dengan_dp_lalu_membayar_qris_simulasi_dan_terkonfirmasi_otomatis(): void
    {
        $budi = $this->pengguna('budi@futcanza.test');
        $lapangan = Lapangan::firstOrFail();

        $response = $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00',
            'lama_sewa' => 1,
            'opsi_pembayaran' => 'dp',
        ]);

        $reservasi = Reservasi::firstOrFail();
        $pembayaran = Pembayaran::firstOrFail();

        $response->assertRedirect(route('pelanggan.pembayaran.qris', $pembayaran));

        $this->assertSame('menunggu_pembayaran', $reservasi->status_reservasi);
        $this->assertSame('dp', $reservasi->opsi_pembayaran);
        $this->assertNull($reservasi->batas_waktu_bayar);

        $this->assertSame('dp', $pembayaran->jenis);
        $this->assertSame('qris', $pembayaran->metode);
        $this->assertSame('menunggu', $pembayaran->status_verifikasi);
        $this->assertEquals(30000.00, (float) $pembayaran->jumlah);
        $this->assertNull($pembayaran->bukti_pembayaran);
        $this->assertNotNull($pembayaran->midtrans_order_id);
        $this->assertStringStartsWith($reservasi->kode_reservasi . '-', $pembayaran->midtrans_order_id);

        $this->actingAs($budi)
            ->get(route('pelanggan.pembayaran.qris', $pembayaran))
            ->assertOk()
            ->assertSee($pembayaran->midtrans_order_id)
            ->assertSee('Mode simulasi')
            ->assertSee('Simulasikan Pembayaran Berhasil')
            ->assertSee('Rp 30.000');

        $this->actingAs($budi)
            ->post(route('pelanggan.pembayaran.simulasi', $pembayaran))
            ->assertRedirect(route('pelanggan.reservasi.show', $reservasi))
            ->assertSessionHas('sukses');

        $pembayaran->refresh();
        $reservasi->refresh();

        $this->assertSame('disetujui', $pembayaran->status_verifikasi);
        $this->assertNotNull($pembayaran->waktu_verifikasi);
        $this->assertSame('dikonfirmasi', $reservasi->status_reservasi);
        $this->assertSame('dikonfirmasi', $reservasi->riwayatTransaksi()->first()->status_sesudah);
        $this->assertEquals(70000.00, $reservasi->sisaTagihan());

        $this->actingAs($budi)
            ->get(route('pelanggan.reservasi.show', $reservasi))
            ->assertOk()
            ->assertSee($reservasi->kode_reservasi)
            ->assertSee('dilunasi tunai di lokasi')
            ->assertDontSee('1234567890')
            ->assertDontSee('Unggah Bukti');
    }

    public function test_pelanggan_memesan_lunas_dan_pembayaran_qris_menutup_seluruh_biaya(): void
    {
        $budi = $this->pengguna('budi@futcanza.test');
        $lapangan = Lapangan::firstOrFail();

        $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00',
            'lama_sewa' => 1,
            'opsi_pembayaran' => 'lunas',
        ])->assertRedirect();

        $reservasi = Reservasi::firstOrFail();
        $pembayaran = Pembayaran::firstOrFail();

        $this->assertSame('lunas', $reservasi->opsi_pembayaran);
        $this->assertSame('lunas', $pembayaran->jenis);
        $this->assertEquals(100000.00, (float) $pembayaran->jumlah);

        $this->actingAs($budi)->post(route('pelanggan.pembayaran.simulasi', $pembayaran))
            ->assertRedirect(route('pelanggan.reservasi.show', $reservasi));

        $reservasi->refresh();
        $this->assertSame('dikonfirmasi', $reservasi->status_reservasi);
        $this->assertSame(0.0, $reservasi->sisaTagihan());

        $this->actingAs($budi)
            ->get(route('pelanggan.reservasi.show', $reservasi))
            ->assertOk()
            ->assertSee('Reservasi ini sudah lunas');
    }

    public function test_webhook_midtrans_dengan_signature_valid_mengonfirmasi_reservasi_otomatis(): void
    {
        config()->set('services.midtrans.server_key', 'kunci-rahasia-test');
        config()->set('services.midtrans.simulasi', false);

        $budi = $this->pengguna('budi@futcanza.test');
        $lapangan = Lapangan::firstOrFail();
        $reservasi = $this->buatReservasi($budi, $lapangan, now()->addDay()->toDateString());

        $pembayaran = app(\App\Services\PembayaranService::class)->mulaiQris($reservasi, $budi, 'dp');

        // Signature tidak valid ditolak
        $this->postJson('/webhook/midtrans', [
            'order_id' => $pembayaran->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => '30000.00',
            'signature_key' => str_repeat('0', 128),
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ])->assertForbidden();

        $this->assertSame('menunggu', $pembayaran->fresh()->status_verifikasi);

        $orderId = $pembayaran->midtrans_order_id;
        $statusCode = '200';
        $grossAmount = '30000.00';
        $signature = hash('sha512', $orderId . $statusCode . $grossAmount . 'kunci-rahasia-test');

        $this->postJson('/webhook/midtrans', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ])->assertOk()->assertJson(['message' => 'OK']);

        $pembayaran->refresh();
        $reservasi->refresh();

        $this->assertSame('disetujui', $pembayaran->status_verifikasi);
        $this->assertNull($pembayaran->id_pemverifikasi);
        $this->assertSame('dikonfirmasi', $reservasi->status_reservasi);
        $this->assertStringContainsString(
            'Midtrans settlement',
            $reservasi->riwayatTransaksi()->first()->keterangan
        );
    }

    public function test_webhook_midtrans_expire_menolak_pembayaran_tanpa_membatalkan_reservasi_dan_bisa_dibayar_ulang(): void
    {
        config()->set('services.midtrans.server_key', 'kunci-rahasia-test');

        $budi = $this->pengguna('budi@futcanza.test');
        $lapangan = Lapangan::firstOrFail();

        $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00',
            'lama_sewa' => 1,
            'opsi_pembayaran' => 'dp',
        ]);

        $reservasi = Reservasi::firstOrFail();
        $pembayaranLama = Pembayaran::firstOrFail();

        $orderId = $pembayaranLama->midtrans_order_id;
        $statusCode = '407';
        $grossAmount = '30000.00';
        $signature = hash('sha512', $orderId . $statusCode . $grossAmount . 'kunci-rahasia-test');

        $this->postJson('/webhook/midtrans', [
            'order_id' => $orderId,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'signature_key' => $signature,
            'transaction_status' => 'expire',
        ])->assertOk();

        $pembayaranLama->refresh();
        $this->assertSame('ditolak', $pembayaranLama->status_verifikasi);
        $this->assertStringContainsString('expire', $pembayaranLama->alasan_penolakan);
        $this->assertSame('menunggu_pembayaran', $reservasi->fresh()->status_reservasi);

        $riwayat = $reservasi->riwayatTransaksi()->first();
        $this->assertSame('menunggu_pembayaran', $riwayat->status_sesudah);
        $this->assertStringContainsString('expire', $riwayat->keterangan);

        $this->actingAs($budi)
            ->get(route('pelanggan.reservasi.show', $reservasi))
            ->assertOk()
            ->assertSee('Pembayaran QRIS sebelumnya tidak berhasil')
            ->assertSee('Buat Ulang Kode QRIS');

        $this->actingAs($budi)->post(route('pelanggan.reservasi.bayar', $reservasi), [
            'opsi_pembayaran' => 'dp',
        ])->assertRedirect();

        $this->assertSame(2, Pembayaran::count());
        $pembayaranBaru = Pembayaran::orderByDesc('id_pembayaran')->firstOrFail();
        $this->assertNotSame($pembayaranLama->id_pembayaran, $pembayaranBaru->id_pembayaran);
        $this->assertSame('menunggu', $pembayaranBaru->status_verifikasi);
        $this->assertSame('ditolak', $pembayaranLama->fresh()->status_verifikasi);
        $this->assertSame('menunggu_pembayaran', $reservasi->fresh()->status_reservasi);
    }

    public function test_pelanggan_tidak_dapat_mengakses_pembayaran_qris_pelanggan_lain(): void
    {
        $budi = $this->pengguna('budi@futcanza.test');
        $siti = $this->pengguna('siti@futcanza.test');
        $lapangan = Lapangan::firstOrFail();

        $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00',
            'lama_sewa' => 1,
        ]);

        $pembayaran = Pembayaran::firstOrFail();

        $this->actingAs($siti)->get(route('pelanggan.pembayaran.qris', $pembayaran))->assertForbidden();
        $this->actingAs($siti)->post(route('pelanggan.pembayaran.simulasi', $pembayaran))->assertForbidden();

        $this->assertSame('menunggu', $pembayaran->fresh()->status_verifikasi);
        $this->assertSame('menunggu_pembayaran', Reservasi::firstOrFail()->status_reservasi);
    }

    public function test_mulai_qris_ulang_memakai_pembayaran_menunggu_yang_sesuai_dan_menolak_yang_lama(): void
    {
        $budi = $this->pengguna('budi@futcanza.test');
        $lapangan = Lapangan::firstOrFail();

        $this->actingAs($budi)->post('/pelanggan/reservasi', [
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => now()->addDay()->toDateString(),
            'jam_mulai' => '10:00',
            'lama_sewa' => 1,
            'opsi_pembayaran' => 'dp',
        ]);

        $reservasi = Reservasi::firstOrFail();
        $pertama = Pembayaran::firstOrFail();

        $this->actingAs($budi)->post(route('pelanggan.reservasi.bayar', $reservasi), [
            'opsi_pembayaran' => 'dp',
        ])->assertRedirect(route('pelanggan.pembayaran.qris', $pertama));

        $this->assertSame(1, Pembayaran::count());

        $this->actingAs($budi)->post(route('pelanggan.reservasi.bayar', $reservasi), [
            'opsi_pembayaran' => 'lunas',
        ])->assertRedirect();

        $this->assertSame(2, Pembayaran::count());

        $pertama->refresh();
        $kedua = Pembayaran::orderByDesc('id_pembayaran')->firstOrFail();

        $this->assertSame('ditolak', $pertama->status_verifikasi);
        $this->assertSame('Diganti dengan pembayaran QRIS baru.', $pertama->alasan_penolakan);
        $this->assertSame('lunas', $kedua->jenis);
        $this->assertEquals(100000.00, (float) $kedua->jumlah);
        $this->assertSame('menunggu', $kedua->status_verifikasi);
    }

    public function test_admin_dapat_mencatat_dp_dan_pelunasan_tunai(): void
    {
        $budi = $this->pengguna('budi@futcanza.test');
        $admin = $this->pengguna('admin@futcanza.test');
        $lapangan = Lapangan::firstOrFail();
        $reservasi = $this->buatReservasi($budi, $lapangan, now()->addDay()->toDateString(), '10:00', 1);

        // DP manual tunai 50.000
        $this->actingAs($admin)->post(route('admin.reservasi.pembayaran', $reservasi), [
            'jenis' => 'dp',
            'metode' => 'tunai',
            'jumlah' => 50000,
            'catatan' => 'Dibayar di kasir',
        ])->assertRedirect()->assertSessionHas('sukses');

        $reservasi->refresh();
        $this->assertSame('dikonfirmasi', $reservasi->status_reservasi);

        $dp = Pembayaran::where('jenis', 'dp')->firstOrFail();
        $this->assertSame('disetujui', $dp->status_verifikasi);
        $this->assertSame('tunai', $dp->metode);
        $this->assertNull($dp->bukti_pembayaran);
        $this->assertSame($admin->id_pengguna, $dp->id_pemverifikasi);

        // Pelunasan sisa 50.000
        $this->actingAs($admin)->post(route('admin.reservasi.pembayaran', $reservasi), [
            'jenis' => 'pelunasan',
            'metode' => 'tunai',
            'jumlah' => 50000,
        ])->assertRedirect()->assertSessionHas('sukses');

        $this->assertSame(2, Pembayaran::count());
        $this->assertSame(0.0, $reservasi->fresh()->sisaTagihan());
        $this->assertSame('dikonfirmasi', $reservasi->fresh()->status_reservasi);

        // Tidak boleh mencatat DP kedua atau nominal melebihi sisa
        $this->actingAs($admin)->post(route('admin.reservasi.pembayaran', $reservasi), [
            'jenis' => 'dp',
            'metode' => 'tunai',
            'jumlah' => 50000,
        ])->assertSessionHas('galat');

        $this->actingAs($admin)->post(route('admin.reservasi.pembayaran', $reservasi), [
            'jenis' => 'pelunasan',
            'metode' => 'tunai',
            'jumlah' => 1000,
        ])->assertSessionHas('galat');

        // Metode selain tunai ditolak validasi
        $this->actingAs($admin)->post(route('admin.reservasi.pembayaran', $reservasi), [
            'jenis' => 'pelunasan',
            'metode' => 'transfer',
            'jumlah' => 1000,
        ])->assertSessionHasErrors('metode');

        $this->assertSame(2, Pembayaran::count());
    }

    public function test_admin_dapat_mencatat_pembayaran_lunas_tunai(): void
    {
        $budi = $this->pengguna('budi@futcanza.test');
        $admin = $this->pengguna('admin@futcanza.test');
        $lapangan = Lapangan::firstOrFail();
        $reservasi = $this->buatReservasi($budi, $lapangan, now()->addDay()->toDateString(), '11:00', 1);

        // Nominal kurang dari total ditolak
        $this->actingAs($admin)->post(route('admin.reservasi.pembayaran', $reservasi), [
            'jenis' => 'lunas',
            'metode' => 'tunai',
            'jumlah' => 50000,
        ])->assertSessionHas('galat');

        $this->assertSame('menunggu_pembayaran', $reservasi->fresh()->status_reservasi);
        $this->assertSame(0, Pembayaran::count());

        $this->actingAs($admin)->post(route('admin.reservasi.pembayaran', $reservasi), [
            'jenis' => 'lunas',
            'metode' => 'tunai',
            'jumlah' => 100000,
        ])->assertRedirect()->assertSessionHas('sukses');

        $pembayaran = Pembayaran::firstOrFail();
        $this->assertSame('lunas', $pembayaran->jenis);
        $this->assertSame('disetujui', $pembayaran->status_verifikasi);
        $this->assertSame('dikonfirmasi', $reservasi->fresh()->status_reservasi);
        $this->assertSame(0.0, $reservasi->fresh()->sisaTagihan());
    }

    public function test_fitur_lama_blokir_slot_dan_unggah_bukti_sudah_dihapus(): void
    {
        $this->assertFalse(Schema::hasTable('slot_terblokir'));
        $this->assertFalse(Route::has('pelanggan.reservasi.bukti'));
        $this->assertFalse(Route::has('admin.pembayaran.index'));
        $this->assertFalse(Route::has('admin.pembayaran.setujui'));
        $this->assertFalse(Route::has('admin.pembayaran.tolak'));
        $this->assertFalse(Route::has('admin.blokir-slot.index'));

        $admin = $this->pengguna('admin@futcanza.test');
        $this->actingAs($admin)->get('/admin/blokir-slot')->assertNotFound();
        $this->actingAs($admin)->get('/admin/pembayaran')->assertNotFound();
    }

    public function test_tarif_tumpang_tindih_ditolak_dan_perubahan_tarif_tidak_mengubah_reservasi_lama(): void
    {
        $admin = $this->pengguna('admin@futcanza.test');
        $budi = $this->pengguna('budi@futcanza.test');
        $lapangan = Lapangan::where('nama_lapangan', 'Lapangan A - Sintetis')->firstOrFail();
        $reservasi = $this->buatReservasi($budi, $lapangan, now()->addDay()->toDateString(), '10:00', 1);

        $this->assertEquals(100000.00, (float) $reservasi->total_biaya);

        // Tarif baru 09:00-12:00 tumpang tindih dengan tarif biasa 08:00-17:00
        $this->actingAs($admin)->post(route('admin.tarif.store', $lapangan), [
            'kategori_jam' => 'sibuk',
            'jam_mulai' => '09:00',
            'jam_selesai' => '12:00',
            'tarif_per_jam' => 120000,
        ])->assertSessionHas('galat');

        $this->assertSame(2, $lapangan->tarif()->count());

        // Ubah tarif biasa menjadi 200.000; reservasi lama tetap 100.000 (snapshot)
        $tarifBiasa = $lapangan->tarif()->where('kategori_jam', 'biasa')->firstOrFail();

        $this->actingAs($admin)->put(route('admin.tarif.update', $tarifBiasa), [
            'kategori_jam' => 'biasa',
            'jam_mulai' => '08:00',
            'jam_selesai' => '17:00',
            'tarif_per_jam' => 200000,
        ])->assertRedirect()->assertSessionHas('sukses');

        $this->assertEquals(100000.00, (float) $reservasi->fresh()->total_biaya);
        $this->assertEquals(100000.00, (float) $reservasi->rincian->first()->tarif_diterapkan);
    }

    public function test_admin_dapat_mengubah_pengaturan_dp_dan_pengaturan_lain(): void
    {
        $admin = $this->pengguna('admin@futcanza.test');

        $this->actingAs($admin)->put(route('admin.pengaturan.update'), [
            'persentase_dp' => 50,
            'batas_ajukan_perubahan_jam' => 12,
            'ambang_sering_tidak_hadir' => 4,
        ])->assertRedirect()->assertSessionHas('sukses');

        $this->assertSame('50', Pengaturan::ambil('persentase_dp'));
        $this->assertSame('12', Pengaturan::ambil('batas_ajukan_perubahan_jam'));

        $budi = $this->pengguna('budi@futcanza.test');
        $lapangan = Lapangan::firstOrFail();
        $reservasi = $this->buatReservasi($budi, $lapangan, now()->addDay()->toDateString(), '10:00', 1);

        $this->assertEquals(50000.00, (float) $reservasi->nominal_dp);
        $this->assertNull($reservasi->batas_waktu_bayar);
    }

    public function test_pelanggan_dapat_mengajukan_perubahan_jadwal_dan_admin_menyetujui(): void
    {
        Pengaturan::simpan('batas_ajukan_perubahan_jam', 0);

        $budi = $this->pengguna('budi@futcanza.test');
        $admin = $this->pengguna('admin@futcanza.test');
        $lapangan = Lapangan::firstOrFail();
        $besok = now()->addDay()->toDateString();
        $reservasi = $this->buatReservasi($budi, $lapangan, $besok, '10:00', 2);

        $pembayaranQris = app(\App\Services\PembayaranService::class)->mulaiQris($reservasi, $budi, 'dp');

        $this->actingAs($budi)->post(route('pelanggan.reservasi.pengajuan', $reservasi), [
            'jenis' => 'perubahan_jadwal',
            'alasan' => 'Ada acara keluarga pada jam tersebut.',
            'tanggal_baru' => $besok,
            'jam_mulai_baru' => '13:00',
        ])->assertRedirect()->assertSessionHas('sukses');

        $pengajuan = PengajuanPerubahan::firstOrFail();
        $this->assertSame('menunggu', $pengajuan->status);
        $this->assertSame('13:00:00', $pengajuan->jam_mulai_baru);
        $this->assertSame('15:00:00', $pengajuan->jam_selesai_baru);

        $this->actingAs($admin)->post(route('admin.pengajuan.setujui', $pengajuan))
            ->assertRedirect()->assertSessionHas('sukses');

        $pengajuan->refresh();
        $reservasi->refresh();

        $this->assertSame('disetujui', $pengajuan->status);
        $this->assertSame($admin->id_pengguna, $pengajuan->id_pemroses);
        $this->assertSame('13:00:00', $reservasi->jam_mulai);
        $this->assertSame('15:00:00', $reservasi->jam_selesai);
        $this->assertSame('menunggu_pembayaran', $reservasi->status_reservasi);

        // QRIS lama ditolak karena nominal berubah setelah jadwal diubah
        $this->assertSame('ditolak', $pembayaranQris->fresh()->status_verifikasi);
        $this->assertStringContainsString('Jadwal reservasi berubah', $pembayaranQris->fresh()->alasan_penolakan);
    }

    public function test_persetujuan_perubahan_jadwal_gagal_bila_jadwal_baru_sudah_terisi(): void
    {
        Pengaturan::simpan('batas_ajukan_perubahan_jam', 0);

        $budi = $this->pengguna('budi@futcanza.test');
        $siti = $this->pengguna('siti@futcanza.test');
        $admin = $this->pengguna('admin@futcanza.test');
        $lapangan = Lapangan::firstOrFail();
        $besok = now()->addDay()->toDateString();

        $reservasiBudi = $this->buatReservasi($budi, $lapangan, $besok, '10:00', 1);

        $this->actingAs($budi)->post(route('pelanggan.reservasi.pengajuan', $reservasiBudi), [
            'jenis' => 'perubahan_jadwal',
            'alasan' => 'Minta pindah ke sore.',
            'tanggal_baru' => $besok,
            'jam_mulai_baru' => '18:00',
        ]);

        // Slot 18:00 diisi pelanggan lain setelah pengajuan dibuat
        $this->buatReservasi($siti, $lapangan, $besok, '18:00', 1);

        $pengajuan = PengajuanPerubahan::firstOrFail();

        $this->actingAs($admin)->post(route('admin.pengajuan.setujui', $pengajuan))
            ->assertSessionHas('galat');

        $this->assertSame('menunggu', $pengajuan->fresh()->status);
        $this->assertSame('10:00:00', $reservasiBudi->fresh()->jam_mulai);
    }

    public function test_pengajuan_pembatalan_disetujui_mengubah_status_reservasi(): void
    {
        Pengaturan::simpan('batas_ajukan_perubahan_jam', 0);

        $budi = $this->pengguna('budi@futcanza.test');
        $admin = $this->pengguna('admin@futcanza.test');
        $lapangan = Lapangan::firstOrFail();
        $reservasi = $this->buatReservasi($budi, $lapangan, now()->addDay()->toDateString());

        $this->actingAs($budi)->post(route('pelanggan.reservasi.pengajuan', $reservasi), [
            'jenis' => 'pembatalan',
            'alasan' => 'Rencana bermain dibatalkan.',
        ])->assertRedirect()->assertSessionHas('sukses');

        $pengajuan = PengajuanPerubahan::firstOrFail();

        $this->actingAs($admin)->post(route('admin.pengajuan.setujui', $pengajuan))
            ->assertRedirect()->assertSessionHas('sukses');

        $this->assertSame('dibatalkan', $reservasi->fresh()->status_reservasi);
        $this->assertSame('disetujui', $pengajuan->fresh()->status);
    }

    public function test_pengajuan_ditolak_admin_tidak_mengubah_status_reservasi_dan_tercatat_di_riwayat(): void
    {
        Pengaturan::simpan('batas_ajukan_perubahan_jam', 0);

        $budi = $this->pengguna('budi@futcanza.test');
        $admin = $this->pengguna('admin@futcanza.test');
        $lapangan = Lapangan::firstOrFail();
        $reservasi = $this->buatReservasi($budi, $lapangan, now()->addDay()->toDateString());
        $jumlahRiwayatAwal = $reservasi->riwayatTransaksi()->count();

        $this->actingAs($budi)->post(route('pelanggan.reservasi.pengajuan', $reservasi), [
            'jenis' => 'pembatalan',
            'alasan' => 'Ingin membatalkan.',
        ]);

        $pengajuan = PengajuanPerubahan::firstOrFail();

        $this->actingAs($admin)->post(route('admin.pengajuan.tolak', $pengajuan), [
            'alasan_penolakan' => 'Pembatalan melewati kebijakan jam yang berlaku.',
        ])->assertRedirect()->assertSessionHas('sukses');

        $this->assertSame('ditolak', $pengajuan->fresh()->status);
        $this->assertSame('menunggu_pembayaran', $reservasi->fresh()->status_reservasi);
        $this->assertSame($jumlahRiwayatAwal + 1, $reservasi->riwayatTransaksi()->count());
    }

    public function test_pengajuan_ditolak_bila_melewati_batas_jam_yang_diatur(): void
    {
        Pengaturan::simpan('batas_ajukan_perubahan_jam', 168);

        $budi = $this->pengguna('budi@futcanza.test');
        $lapangan = Lapangan::firstOrFail();
        $reservasi = $this->buatReservasi($budi, $lapangan, now()->addDay()->toDateString());

        $this->actingAs($budi)->post(route('pelanggan.reservasi.pengajuan', $reservasi), [
            'jenis' => 'pembatalan',
            'alasan' => 'Ingin membatalkan.',
        ])->assertSessionHas('galat');

        $this->assertSame(0, PengajuanPerubahan::count());
    }

    public function test_admin_dapat_mengubah_data_pelanggan_dan_menerapkan_ambang_tidak_hadir(): void
    {
        Pengaturan::simpan('ambang_sering_tidak_hadir', 2);

        $admin = $this->pengguna('admin@futcanza.test');
        $pelanggan = Pelanggan::whereHas('pengguna', fn ($q) => $q->where('email', 'budi@futcanza.test'))->firstOrFail();
        $pelanggan->update(['jumlah_tidak_hadir' => 2]);

        $this->actingAs($admin)->patch(route('admin.pelanggan.terapkan-ambang', $pelanggan))
            ->assertRedirect()->assertSessionHas('sukses');

        $this->assertTrue($pelanggan->fresh()->sering_tidak_hadir);

        $this->actingAs($admin)->put(route('admin.pelanggan.update', $pelanggan), [
            'nama_pelanggan' => 'Budi Santoso Baru',
            'nomor_telepon' => '081200000000',
            'catatan' => 'Pelanggan langganan.',
            'sering_tidak_hadir' => '1',
        ])->assertRedirect(route('admin.pelanggan.show', $pelanggan));

        $this->assertSame('Budi Santoso Baru', $pelanggan->fresh()->nama_pelanggan);
        $this->assertSame('081200000000', $pelanggan->fresh()->nomor_telepon);
    }

    public function test_halaman_terkait_dapat_dibuka_tanpa_error(): void
    {
        $admin = $this->pengguna('admin@futcanza.test');
        $budi = $this->pengguna('budi@futcanza.test');
        $lapangan = Lapangan::firstOrFail();
        $reservasi = $this->buatReservasi($budi, $lapangan, now()->addDay()->toDateString());
        $pembayaran = app(\App\Services\PembayaranService::class)->mulaiQris($reservasi, $budi, 'dp');

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reservasi.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.pengajuan.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.pelanggan.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.pelanggan.show', $reservasi->pelanggan))->assertOk();
        $this->actingAs($admin)->get(route('admin.pelanggan.edit', $reservasi->pelanggan))->assertOk();
        $this->actingAs($admin)->get(route('admin.tarif.index', $lapangan))->assertOk();
        $this->actingAs($admin)->get(route('admin.pengaturan.edit'))->assertOk();
        $this->actingAs($admin)->get(route('admin.reservasi.show', $reservasi))->assertOk();
        $this->actingAs($admin)->get(route('admin.reservasi.index'))->assertOk();

        $this->actingAs($budi)->get(route('pelanggan.reservasi.index'))->assertOk();
        $this->actingAs($budi)->get(route('pelanggan.reservasi.show', $reservasi))->assertOk();
        $this->actingAs($budi)->get(route('pelanggan.pembayaran.qris', $pembayaran))->assertOk();
    }

    private function pengguna(string $email): Pengguna
    {
        return Pengguna::where('email', $email)->firstOrFail();
    }

    private function buatReservasi(
        Pengguna $pengguna,
        Lapangan $lapangan,
        string $tanggal,
        string $jamMulai = '10:00',
        int $lamaSewa = 1
    ): Reservasi {
        $pelanggan = Pelanggan::firstOrCreate(
            ['id_pengguna' => $pengguna->id_pengguna],
            [
                'nama_pelanggan' => $pengguna->nama,
                'nomor_telepon' => '081234567890',
                'jumlah_tidak_hadir' => 0,
                'sering_tidak_hadir' => false,
            ]
        );

        return app(ReservasiService::class)->buatReservasi(
            $lapangan,
            $pelanggan,
            $pengguna,
            $tanggal,
            $jamMulai,
            $lamaSewa
        );
    }
}
