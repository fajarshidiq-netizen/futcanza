<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\PengajuanPerubahan;
use App\Models\Pengguna;
use App\Models\Reservasi;
use App\Models\RiwayatTransaksi;
use App\Models\RincianReservasi;
use App\Services\LaporanService;
use App\Services\OkupansiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class Sprint3LaporanDanOkupansiTest extends TestCase
{
    use RefreshDatabase;

    private int $nomorReservasi = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_dashboard_admin_menampilkan_ringkasan_status_dan_riwayat_terbaru(): void
    {
        $admin = $this->pengguna('admin@futcanza.test');
        $lapangan = Lapangan::where('nama_lapangan', 'Lapangan A - Sintetis')->firstOrFail();
        $hariIni = now()->toDateString();

        $reservasiHariIni = $this->buatReservasiMentah($lapangan, $hariIni, '10:00', 1, 'dikonfirmasi', $admin);
        $this->buatReservasiMentah($lapangan, $hariIni, '12:00', 1, 'menunggu_verifikasi', $admin);
        $this->buatReservasiMentah($lapangan, now()->addDay()->toDateString(), '10:00', 1, 'selesai', $admin);
        $this->buatReservasiMentah($lapangan, now()->subDay()->toDateString(), '10:00', 1, 'dibatalkan', $admin);

        $this->buatPembayaran($reservasiHariIni, 'qris', 30000, 'menunggu', null);

        PengajuanPerubahan::create([
            'id_reservasi' => $reservasiHariIni->id_reservasi,
            'jenis' => 'pembatalan',
            'alasan' => 'Ingin membatalkan jadwal.',
            'status' => 'menunggu',
        ]);

        RiwayatTransaksi::create([
            'id_reservasi' => $reservasiHariIni->id_reservasi,
            'id_pengguna' => $admin->id_pengguna,
            'status_sebelum' => null,
            'status_sesudah' => 'dikonfirmasi',
            'keterangan' => 'Reservasi uji dashboard',
            'waktu_perubahan' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Dashboard Operasional');
        $response->assertSee('Reservasi Hari Ini');
        $response->assertSee('Menunggu Verifikasi');
        $response->assertSee('Pengajuan Menunggu');
        $response->assertSee('Status reservasi');
        $response->assertSee('Jadwal main hari ini');
        $response->assertSee('Riwayat transaksi terbaru');
        $response->assertSee($reservasiHariIni->kode_reservasi);
        $response->assertSee('Reservasi uji dashboard');
        $response->assertSee('Ada 1 pengajuan perubahan yang menunggu keputusan.');
        $response->assertSee('1 pembayaran QRIS masih menunggu pelunasan.');

        $ringkasan = $response->viewData('ringkasan');
        $this->assertSame(2, $ringkasan['reservasi_hari_ini']);
        $this->assertSame(4, $ringkasan['total_reservasi']);
        $this->assertSame(1, $ringkasan['menunggu_pembayaran'] + $ringkasan['menunggu_verifikasi']);
        $this->assertSame(1, $ringkasan['menunggu_verifikasi']);
        $this->assertSame(1, $ringkasan['pengajuan_menunggu']);
        $this->assertSame(1, $ringkasan['qris_menunggu']);

        $jumlahPerStatus = collect($response->viewData('jumlahPerStatus'))->keyBy('kode');
        $this->assertSame(1, $jumlahPerStatus['dikonfirmasi']['jumlah']);
        $this->assertSame(1, $jumlahPerStatus['menunggu_verifikasi']['jumlah']);
        $this->assertSame(1, $jumlahPerStatus['selesai']['jumlah']);
        $this->assertSame(1, $jumlahPerStatus['dibatalkan']['jumlah']);
        $this->assertSame(0, $jumlahPerStatus['menunggu_pembayaran']['jumlah']);
        $this->assertSame(0, $jumlahPerStatus['tidak_hadir']['jumlah']);
    }

    public function test_pemilik_dapat_login_dan_membuka_semua_halaman_laporan(): void
    {
        $pemilik = $this->pengguna('pemilik@futcanza.test');

        $this->post('/masuk', [
            'email' => $pemilik->email,
            'kata_sandi' => 'password',
        ])->assertRedirect(route('pemilik.laporan.pendapatan'));

        $this->assertAuthenticatedAs($pemilik);

        $this->get(route('pemilik.laporan.pendapatan'))
            ->assertOk()
            ->assertSee('Pendapatan harian')
            ->assertSee('Rincian bulanan');

        $this->get(route('pemilik.laporan.reservasi'))
            ->assertOk()
            ->assertSee('Reservasi harian')
            ->assertSee('Reservasi per lapangan');

        $this->get(route('pemilik.okupansi.index'))
            ->assertOk()
            ->assertSee('Trafik per jam')
            ->assertSee('Okupansi per lapangan');

        $this->get(route('pemilik.perbandingan'))
            ->assertOk()
            ->assertSee('Ringkasan perbandingan')
            ->assertSee('Perbandingan per lapangan');

        $this->post(route('keluar'))->assertRedirect(route('beranda'));
        $this->assertGuest();

        $this->get(route('pemilik.laporan.pendapatan'))->assertRedirect(route('masuk'));

        $admin = $this->pengguna('admin@futcanza.test');
        $pelanggan = $this->pengguna('budi@futcanza.test');
        $this->actingAs($admin)->get(route('pemilik.laporan.pendapatan'))->assertForbidden();
        $this->actingAs($pelanggan)->get(route('pemilik.okupansi.index'))->assertForbidden();
    }

    public function test_pemilik_tidak_dapat_mengubah_data_lewat_rute_post_put_patch_delete(): void
    {
        $pemilik = $this->pengguna('pemilik@futcanza.test');
        $lapangan = Lapangan::firstOrFail();
        $reservasi = $this->buatReservasiMentah($lapangan, '2026-12-10', '10:00', 1, 'menunggu_pembayaran');

        $jumlahReservasi = Reservasi::count();
        $jumlahLapangan = Lapangan::count();
        $jumlahPembayaran = Pembayaran::count();

        $permintaan = [
            ['post', '/pemilik/laporan/pendapatan'],
            ['post', '/pemilik/reservasi'],
            ['put', '/pemilik/okupansi'],
            ['patch', '/pemilik/perbandingan'],
            ['delete', '/pemilik/ekspor/csv'],
            ['post', '/pemilik/pengaturan'],
            ['put', '/pemilik/lapangan/' . $lapangan->id_lapangan],
            ['delete', '/pemilik/lapangan/' . $lapangan->id_lapangan],
            ['post', '/pemilik'],
        ];

        foreach ($permintaan as [$metode, $url]) {
            $this->actingAs($pemilik)->call($metode, $url)->assertForbidden();
        }

        $this->assertSame($jumlahReservasi, Reservasi::count());
        $this->assertSame($jumlahLapangan, Lapangan::count());
        $this->assertSame($jumlahPembayaran, Pembayaran::count());
        $this->assertSame('menunggu_pembayaran', $reservasi->fresh()->status_reservasi);
    }

    public function test_pendapatan_hanya_menghitung_pembayaran_disetujui_pada_rentang_tanggal_yang_benar(): void
    {
        $lapangan = Lapangan::firstOrFail();
        $r1 = $this->buatReservasiMentah($lapangan, '2026-12-05', '10:00', 1, 'dikonfirmasi');
        $r2 = $this->buatReservasiMentah($lapangan, '2026-12-05', '12:00', 1, 'dikonfirmasi');
        $r3 = $this->buatReservasiMentah($lapangan, '2026-12-06', '10:00', 1, 'dikonfirmasi');

        $this->buatPembayaran($r1, 'qris', 30000, 'disetujui', '2026-12-05 09:00:00');
        $this->buatPembayaran($r2, 'tunai', 50000, 'disetujui', '2026-12-05 10:00:00');
        $this->buatPembayaran($r3, 'transfer', 20000, 'disetujui', null, '2026-12-06 11:00:00');

        // Di luar rentang tanggal yang dipilih.
        $this->buatPembayaran($r1, 'qris', 40000, 'disetujui', '2026-12-04 23:59:59');
        $this->buatPembayaran($r2, 'qris', 60000, 'disetujui', '2026-12-08 00:00:00');

        // Status selain disetujui tidak dihitung.
        $this->buatPembayaran($r1, 'qris', 70000, 'menunggu', null, '2026-12-05 12:00:00');
        $this->buatPembayaran($r2, 'tunai', 80000, 'ditolak', '2026-12-05 13:00:00');

        $laporan = app(LaporanService::class)->ringkasanPendapatan('2026-12-05', '2026-12-06');

        $this->assertSame(100000.0, $laporan['total']);
        $this->assertSame(3, $laporan['jumlah_transaksi']);
        $this->assertEqualsWithDelta(33333.33, $laporan['rata_rata'], 0.001);
        $this->assertSame(30000.0, $laporan['per_metode']['qris']);
        $this->assertSame(50000.0, $laporan['per_metode']['tunai']);
        $this->assertSame(20000.0, $laporan['per_metode']['transfer']);

        $this->assertCount(2, $laporan['harian']);
        $this->assertSame('2026-12-05', $laporan['harian'][0]['tanggal']);
        $this->assertSame(80000.0, $laporan['harian'][0]['total']);
        $this->assertSame(2, $laporan['harian'][0]['jumlah_transaksi']);
        $this->assertSame('2026-12-06', $laporan['harian'][1]['tanggal']);
        $this->assertSame(20000.0, $laporan['harian'][1]['total']);
        $this->assertSame(1, $laporan['harian'][1]['jumlah_transaksi']);

        $this->assertCount(1, $laporan['bulanan']);
        $this->assertSame('Desember 2026', $laporan['bulanan'][0]['label']);
        $this->assertSame(100000.0, $laporan['bulanan'][0]['total']);

        $pemilik = $this->pengguna('pemilik@futcanza.test');
        $response = $this->actingAs($pemilik)->get(
            '/pemilik/laporan/pendapatan?tanggal_mulai=2026-12-05&tanggal_selesai=2026-12-06'
        );

        $response->assertOk();
        $response->assertSee('Rp 100.000');
        $response->assertSee('3 transaksi disetujui');
        $response->assertSee('Desember 2026');
        $this->assertSame(100000.0, $response->viewData('laporan')['total']);
    }

    public function test_okupansi_menghitung_jam_terpakai_dan_tersedia_sesuai_rumus(): void
    {
        $lapanganA = Lapangan::where('nama_lapangan', 'Lapangan A - Sintetis')->firstOrFail();
        $lapanganB = Lapangan::where('nama_lapangan', 'Lapangan B - Vinyl')->firstOrFail();
        $lapanganC = Lapangan::where('nama_lapangan', 'Lapangan C - Interlock')->firstOrFail();

        // 3 lapangan x 2 hari x 15 jam (08:00-23:00) = 90 jam tersedia.
        $this->buatReservasiMentah($lapanganA, '2026-01-05', '10:00', 2, 'dikonfirmasi');
        $this->buatReservasiMentah($lapanganA, '2026-01-06', '18:00', 2, 'selesai');
        $this->buatReservasiMentah($lapanganB, '2026-01-05', '08:00', 1, 'dikonfirmasi');
        $this->buatReservasiMentah($lapanganC, '2026-01-05', '09:00', 1, 'menunggu_pembayaran');
        $this->buatReservasiMentah($lapanganB, '2026-01-06', '10:00', 2, 'dibatalkan');

        $service = app(OkupansiService::class);
        $laporan = $service->laporan('2026-01-05', '2026-01-06');

        $this->assertSame(5.0, $laporan['jam_terpakai']);
        $this->assertSame(90.0, $laporan['jam_tersedia']);
        $this->assertSame(5.6, $laporan['okupansi_persen']);
        $this->assertSame(2, $laporan['jumlah_hari']);
        $this->assertSame(5, $laporan['total_sesi']);

        $perLapangan = collect($laporan['per_lapangan'])->keyBy('nama_lapangan');

        $this->assertSame(4.0, $perLapangan['Lapangan A - Sintetis']['jam_terpakai']);
        $this->assertSame(30.0, $perLapangan['Lapangan A - Sintetis']['jam_tersedia']);
        $this->assertSame(13.3, $perLapangan['Lapangan A - Sintetis']['okupansi_persen']);
        $this->assertSame(1.0, $perLapangan['Lapangan B - Vinyl']['jam_terpakai']);
        $this->assertSame(30.0, $perLapangan['Lapangan B - Vinyl']['jam_tersedia']);
        $this->assertSame(3.3, $perLapangan['Lapangan B - Vinyl']['okupansi_persen']);
        $this->assertSame(0.0, $perLapangan['Lapangan C - Interlock']['jam_terpakai']);
        $this->assertSame(0.0, $perLapangan['Lapangan C - Interlock']['okupansi_persen']);

        $this->assertSame(3.0, $laporan['tren_harian'][0]['jam_terpakai']);
        $this->assertSame(6.7, $laporan['tren_harian'][0]['okupansi_persen']);
        $this->assertSame(2.0, $laporan['tren_harian'][1]['jam_terpakai']);
        $this->assertSame(4.4, $laporan['tren_harian'][1]['okupansi_persen']);

        $trafik = collect($laporan['trafik_jam'])->keyBy('jam');
        $this->assertCount(15, $laporan['trafik_jam']);
        $this->assertSame(1, $trafik['08:00']['jumlah']);
        $this->assertSame(0, $trafik['09:00']['jumlah']);
        $this->assertSame(1, $trafik['10:00']['jumlah']);
        $this->assertSame(1, $trafik['11:00']['jumlah']);
        $this->assertSame(1, $trafik['18:00']['jumlah']);
        $this->assertSame(1, $trafik['19:00']['jumlah']);
        $this->assertSame(0, $trafik['22:00']['jumlah']);

        $this->assertSame(['jam' => '08:00', 'jumlah' => 1], $laporan['jam_paling_ramai']);
        $this->assertSame(['jam' => '09:00', 'jumlah' => 0], $laporan['jam_paling_sepi']);

        $pemilik = $this->pengguna('pemilik@futcanza.test');
        $response = $this->actingAs($pemilik)->get(route('pemilik.okupansi.index', [
            'mulai' => '2026-01-05',
            'selesai' => '2026-01-06',
        ]));

        $response->assertOk();
        $response->assertSee('Tingkat okupansi');
        $response->assertSee('5,6%');
        $response->assertSee('Jam paling ramai');
        $response->assertSee('Jam paling sepi');
        $response->assertSee('10:00');
        $response->assertSee('09:00');
        $response->assertSee('5 sesi tercatat');
        $response->assertSee('Lapangan A - Sintetis');

        // Cache harus kedaluwarsa otomatis saat data reservasi berubah.
        $reservasiSelesai = Reservasi::query()
            ->whereDate('tanggal_main', '2026-01-06')
            ->where('status_reservasi', 'selesai')
            ->firstOrFail();
        $reservasiSelesai->update(['status_reservasi' => 'dibatalkan']);

        $laporanBaru = $service->laporan('2026-01-05', '2026-01-06');
        $this->assertSame(3.0, $laporanBaru['jam_terpakai']);
        $this->assertSame(3.3, $laporanBaru['okupansi_persen']);

        // Rentang tanpa data tetap tampil aman dengan nilai nol.
        $this->actingAs($pemilik)
            ->get(route('pemilik.okupansi.index', [
                'mulai' => '2026-02-01',
                'selesai' => '2026-02-01',
            ]))
            ->assertOk()
            ->assertSee('0,0%')
            ->assertSee('Belum ada');
    }

    public function test_perbandingan_periode_menghitung_pemakaian_dan_pendapatan_antarperiode(): void
    {
        $lapanganA = Lapangan::where('nama_lapangan', 'Lapangan A - Sintetis')->firstOrFail();
        $lapanganB = Lapangan::where('nama_lapangan', 'Lapangan B - Vinyl')->firstOrFail();

        // Periode A: 1-2 Desember 2026 (2 hari, 90 jam tersedia).
        $a1 = $this->buatReservasiMentah($lapanganA, '2026-12-01', '10:00', 2, 'dikonfirmasi');
        $a2 = $this->buatReservasiMentah($lapanganB, '2026-12-02', '10:00', 1, 'selesai');
        $this->buatPembayaran($a1, 'qris', 100000, 'disetujui', '2026-12-01 12:00:00');
        $this->buatPembayaran($a2, 'tunai', 50000, 'disetujui', '2026-12-02 12:00:00');

        // Periode B: 5-7 Desember 2026 (3 hari, 135 jam tersedia).
        $b1 = $this->buatReservasiMentah($lapanganA, '2026-12-05', '10:00', 2, 'dikonfirmasi');
        $b2 = $this->buatReservasiMentah($lapanganA, '2026-12-06', '10:00', 1, 'dikonfirmasi');
        $b3 = $this->buatReservasiMentah($lapanganB, '2026-12-07', '10:00', 1, 'dikonfirmasi');
        $this->buatPembayaran($b1, 'qris', 100000, 'disetujui', '2026-12-05 12:00:00');
        $this->buatPembayaran($b2, 'qris', 50000, 'disetujui', '2026-12-06 12:00:00');
        $this->buatPembayaran($b3, 'tunai', 40000, 'disetujui', '2026-12-07 12:00:00');

        $laporan = app(LaporanService::class)->bandingkanPeriode(
            '2026-12-01',
            '2026-12-02',
            '2026-12-05',
            '2026-12-07'
        );

        $this->assertSame(150000.0, $laporan['periode_a']['pendapatan']);
        $this->assertSame(190000.0, $laporan['periode_b']['pendapatan']);
        $this->assertSame(2, $laporan['periode_a']['jumlah_transaksi']);
        $this->assertSame(3, $laporan['periode_b']['jumlah_transaksi']);
        $this->assertSame(2, $laporan['periode_a']['reservasi_terpakai']);
        $this->assertSame(3, $laporan['periode_b']['reservasi_terpakai']);
        $this->assertSame(3.0, $laporan['periode_a']['jam_terpakai']);
        $this->assertSame(4.0, $laporan['periode_b']['jam_terpakai']);
        $this->assertSame(3.3, $laporan['periode_a']['okupansi_persen']);
        $this->assertSame(3.0, $laporan['periode_b']['okupansi_persen']);

        $metrik = collect($laporan['perbandingan'])->keyBy('kunci');

        $this->assertSame(26.7, $metrik['pendapatan']['perubahan_persen']);
        $this->assertSame(50.0, $metrik['jumlah_transaksi']['perubahan_persen']);
        $this->assertSame(50.0, $metrik['reservasi_terpakai']['perubahan_persen']);
        $this->assertSame(33.3, $metrik['jam_terpakai']['perubahan_persen']);
        $this->assertSame(-9.1, $metrik['okupansi_persen']['perubahan_persen']);

        $perLapangan = collect($laporan['per_lapangan'])->keyBy('nama_lapangan');
        $this->assertSame(100000.0, $perLapangan['Lapangan A - Sintetis']['pendapatan_a']);
        $this->assertSame(150000.0, $perLapangan['Lapangan A - Sintetis']['pendapatan_b']);
        $this->assertSame(50.0, $perLapangan['Lapangan A - Sintetis']['perubahan_pendapatan_persen']);
        $this->assertSame(6.7, $perLapangan['Lapangan A - Sintetis']['okupansi_a']);
        $this->assertSame(6.7, $perLapangan['Lapangan A - Sintetis']['okupansi_b']);
        $this->assertSame(50000.0, $perLapangan['Lapangan B - Vinyl']['pendapatan_a']);
        $this->assertSame(40000.0, $perLapangan['Lapangan B - Vinyl']['pendapatan_b']);
        $this->assertSame(-20.0, $perLapangan['Lapangan B - Vinyl']['perubahan_pendapatan_persen']);
        $this->assertSame(3.3, $perLapangan['Lapangan B - Vinyl']['okupansi_a']);
        $this->assertSame(2.2, $perLapangan['Lapangan B - Vinyl']['okupansi_b']);

        $pemilik = $this->pengguna('pemilik@futcanza.test');
        $response = $this->actingAs($pemilik)->get(route('pemilik.perbandingan', [
            'a_mulai' => '2026-12-01',
            'a_selesai' => '2026-12-02',
            'b_mulai' => '2026-12-05',
            'b_selesai' => '2026-12-07',
        ]));

        $response->assertOk();
        $response->assertSee('Rp 190.000');
        $response->assertSee('+26,7%');
        $response->assertSee('-20,0%');
        $response->assertSee('Perbandingan per lapangan');
        $this->assertSame(190000.0, $response->viewData('laporan')['periode_b']['pendapatan']);
    }

    public function test_ekspor_csv_xlsx_pdf_menghasilkan_berkas_valid(): void
    {
        $lapangan = Lapangan::firstOrFail();
        $r1 = $this->buatReservasiMentah($lapangan, '2026-12-05', '10:00', 2, 'dikonfirmasi');
        $r2 = $this->buatReservasiMentah($lapangan, '2026-12-06', '10:00', 1, 'selesai');
        $r3 = $this->buatReservasiMentah($lapangan, '2026-11-10', '10:00', 1, 'dikonfirmasi');
        $this->buatPembayaran($r1, 'qris', 100000, 'disetujui', '2026-12-05 12:00:00');
        $this->buatPembayaran($r2, 'tunai', 50000, 'disetujui', '2026-12-06 12:00:00');
        $this->buatPembayaran($r3, 'transfer', 75000, 'disetujui', '2026-11-10 12:00:00');

        $pemilik = $this->pengguna('pemilik@futcanza.test');

        $judulLaporan = [
            'pendapatan' => 'Laporan Pendapatan',
            'reservasi' => 'Laporan Reservasi',
            'okupansi' => 'Laporan Okupansi',
            'perbandingan' => 'Laporan Perbandingan Periode',
        ];

        foreach (array_keys($judulLaporan) as $jenisLaporan) {
            $parameter = $jenisLaporan === 'perbandingan'
                ? [
                    'a_mulai' => '2026-11-01',
                    'a_selesai' => '2026-11-30',
                    'b_mulai' => '2026-12-01',
                    'b_selesai' => '2026-12-10',
                ]
                : [
                    'mulai' => '2026-12-05',
                    'selesai' => '2026-12-06',
                ];

            // CSV
            $responseCsv = $this->actingAs($pemilik)->get(route('pemilik.ekspor', array_merge([
                'format' => 'csv',
                'laporan' => $jenisLaporan,
            ], $parameter)));

            $responseCsv->assertOk();
            $this->assertStringContainsString('attachment', (string) $responseCsv->headers->get('content-disposition'));
            $this->assertStringContainsString('laporan-' . $jenisLaporan . '-', (string) $responseCsv->headers->get('content-disposition'));
            $csv = $this->kontenResponse($responseCsv);
            $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
            $this->assertStringContainsString($judulLaporan[$jenisLaporan], $csv);
            if ($jenisLaporan === 'pendapatan') {
                $this->assertStringContainsString('Rp 150.000', $csv);
                $this->assertStringContainsString('Total pendapatan', $csv);
            }
            if ($jenisLaporan === 'reservasi') {
                $this->assertStringContainsString('Reservasi per lapangan', $csv);
            }
            if ($jenisLaporan === 'okupansi') {
                $this->assertStringContainsString('Okupansi per lapangan', $csv);
            }
            if ($jenisLaporan === 'perbandingan') {
                $this->assertStringContainsString('Ringkasan perbandingan', $csv);
                $this->assertStringContainsString('Rp 75.000', $csv);
            }

            // Excel (XLSX)
            $responseXlsx = $this->actingAs($pemilik)->get(route('pemilik.ekspor', array_merge([
                'format' => 'xlsx',
                'laporan' => $jenisLaporan,
            ], $parameter)));

            $responseXlsx->assertOk();
            $this->assertStringContainsString('.xlsx', (string) $responseXlsx->headers->get('content-disposition'));
            $xlsx = $this->kontenResponse($responseXlsx);
            $this->assertStringStartsWith("PK\x03\x04", $xlsx);

            $berkasSementara = tempnam(sys_get_temp_dir(), 'futcanza-xlsx-');
            file_put_contents($berkasSementara, $xlsx);

            try {
                $spreadsheet = IOFactory::load($berkasSementara);
                $baris = $spreadsheet->getActiveSheet()->toArray();
                $this->assertSame($judulLaporan[$jenisLaporan], $baris[0][0]);
                $this->assertGreaterThan(3, count($baris));
                $spreadsheet->disconnectWorksheets();
            } finally {
                @unlink($berkasSementara);
            }

            // PDF
            $responsePdf = $this->actingAs($pemilik)->get(route('pemilik.ekspor', array_merge([
                'format' => 'pdf',
                'laporan' => $jenisLaporan,
            ], $parameter)));

            $responsePdf->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $responsePdf->headers->get('content-type'));
            $this->assertStringContainsString('.pdf', (string) $responsePdf->headers->get('content-disposition'));
            $pdf = $this->kontenResponse($responsePdf);
            $this->assertStringStartsWith('%PDF', $pdf);
            $this->assertGreaterThan(1000, strlen($pdf));
        }
    }

    public function test_filter_tanggal_dan_jenis_laporan_tidak_valid_ditolak(): void
    {
        $pemilik = $this->pengguna('pemilik@futcanza.test');

        $this->actingAs($pemilik)
            ->get(route('pemilik.laporan.pendapatan', [
                'mulai' => '2026-12-10',
                'selesai' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('selesai');

        $this->actingAs($pemilik)
            ->get(route('pemilik.laporan.pendapatan', ['mulai' => '10-12-2026']))
            ->assertSessionHasErrors('mulai');

        $this->actingAs($pemilik)
            ->get(route('pemilik.perbandingan', [
                'a_mulai' => '2026-12-10',
                'a_selesai' => '2026-12-01',
            ]))
            ->assertSessionHasErrors('a_selesai');

        $this->actingAs($pemilik)
            ->get(route('pemilik.perbandingan', [
                'a_mulai' => '2026-12-01',
                'a_selesai' => '2026-12-02',
                'b_mulai' => '2026-12-07',
                'b_selesai' => '2026-12-05',
            ]))
            ->assertSessionHasErrors('b_selesai');

        $this->actingAs($pemilik)
            ->get(route('pemilik.ekspor', ['format' => 'csv', 'laporan' => 'tidak-dikenal']))
            ->assertSessionHasErrors('laporan');
    }

    private function pengguna(string $email): Pengguna
    {
        return Pengguna::where('email', $email)->firstOrFail();
    }

    private function kontenResponse(\Illuminate\Testing\TestResponse $response): string
    {
        $base = $response->baseResponse;

        if ($base instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse) {
            $berkas = $base->getFile()->getPathname();
            $konten = (string) file_get_contents($berkas);
            @unlink($berkas);

            return $konten;
        }

        if ($base instanceof \Symfony\Component\HttpFoundation\StreamedResponse) {
            return (string) $response->streamedContent();
        }

        return (string) $response->getContent();
    }

    private function buatReservasiMentah(
        Lapangan $lapangan,
        string $tanggal,
        string $jamMulai,
        int $lamaSewa,
        string $status,
        ?Pengguna $pembuat = null
    ): Reservasi {
        $pembuat ??= $this->pengguna('admin@futcanza.test');
        $pelanggan = Pelanggan::firstOrFail();
        $jamMulaiCarbon = Carbon::createFromFormat('H:i', $jamMulai);
        $jamSelesai = $jamMulaiCarbon->copy()->addHours($lamaSewa);
        $tarifPerJam = 100000.0;

        $reservasi = Reservasi::create([
            'kode_reservasi' => sprintf('TST-%03d-%s', ++$this->nomorReservasi, Str::upper(Str::random(6))),
            'id_pelanggan' => $pelanggan->id_pelanggan,
            'id_lapangan' => $lapangan->id_lapangan,
            'tanggal_main' => $tanggal,
            'jam_mulai' => $jamMulaiCarbon->format('H:i:s'),
            'jam_selesai' => $jamSelesai->format('H:i:s'),
            'lama_sewa' => $lamaSewa,
            'total_biaya' => $tarifPerJam * $lamaSewa,
            'nominal_dp' => 30000,
            'opsi_pembayaran' => 'dp',
            'batas_waktu_bayar' => null,
            'status_reservasi' => $status,
            'id_pembuat' => $pembuat->id_pengguna,
        ]);

        for ($i = 0; $i < $lamaSewa; $i++) {
            $jamSlot = $jamMulaiCarbon->copy()->addHours($i);

            RincianReservasi::create([
                'id_reservasi' => $reservasi->id_reservasi,
                'jam_mulai' => $jamSlot->format('H:i:s'),
                'kategori_jam' => (int) $jamSlot->format('H') >= 17 ? 'sibuk' : 'biasa',
                'tarif_diterapkan' => $tarifPerJam,
            ]);
        }

        return $reservasi;
    }

    private function buatPembayaran(
        Reservasi $reservasi,
        string $metode,
        float $jumlah,
        string $status,
        ?string $waktuVerifikasi,
        ?string $waktuBayar = null
    ): Pembayaran {
        $pembayaran = new Pembayaran();
        $pembayaran->forceFill([
            'id_reservasi' => $reservasi->id_reservasi,
            'jenis' => 'lunas',
            'metode' => $metode,
            'jumlah' => $jumlah,
            'status_verifikasi' => $status,
            'waktu_bayar' => $waktuBayar ?? $waktuVerifikasi ?? now(),
            'waktu_verifikasi' => $waktuVerifikasi,
        ]);
        $pembayaran->save();

        return $pembayaran;
    }
}
