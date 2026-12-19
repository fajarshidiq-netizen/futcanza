<?php

namespace Tests\Feature;

use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Pengguna;
use App\Models\Reservasi;
use App\Services\PembayaranService;
use App\Services\ReservasiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class KeamananDasarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_tamu_dan_peran_lain_tidak_dapat_mengakses_area_terlindungi(): void
    {
        $admin = $this->pengguna('admin@futcanza.test');
        $pemilik = $this->pengguna('pemilik@futcanza.test');
        $pelanggan = $this->pengguna('budi@futcanza.test');

        foreach (['/admin/dashboard', '/pemilik/laporan/pendapatan', '/pemilik/perbandingan', '/pelanggan/reservasi'] as $url) {
            $this->get($url)->assertRedirect(route('masuk'));
        }

        // Pelanggan tidak masuk area admin maupun pemilik.
        $this->actingAs($pelanggan)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($pelanggan)->get('/admin/reservasi')->assertForbidden();
        $this->actingAs($pelanggan)->get('/pemilik/laporan/pendapatan')->assertForbidden();
        $this->actingAs($pelanggan)->get('/pemilik/okupansi')->assertForbidden();

        // Pemilik tidak masuk area admin maupun pelanggan.
        $this->actingAs($pemilik)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($pemilik)->get('/admin/pelanggan')->assertForbidden();
        $this->actingAs($pemilik)->get('/pelanggan/reservasi')->assertForbidden();

        // Admin tidak masuk area pemilik maupun pelanggan.
        $this->actingAs($admin)->get('/pemilik/laporan/pendapatan')->assertForbidden();
        $this->actingAs($admin)->get('/pemilik/okupansi')->assertForbidden();
        $this->actingAs($admin)->get('/pelanggan/reservasi')->assertForbidden();
    }

    public function test_idor_reservasi_dan_pembayaran_pelanggan_lain_ditolak(): void
    {
        $budi = $this->pengguna('budi@futcanza.test');
        $siti = $this->pengguna('siti@futcanza.test');
        $lapangan = Lapangan::firstOrFail();

        $reservasiBudi = $this->buatReservasi($budi, $lapangan, now()->addDay()->toDateString(), '10:00', 1);
        $pembayaranBudi = app(PembayaranService::class)->mulaiQris($reservasiBudi, $budi, 'dp');

        // Pemilik reservasi tetap bisa membuka datanya sendiri.
        $this->actingAs($budi)->get(route('pelanggan.reservasi.show', $reservasiBudi))->assertOk();
        $this->actingAs($budi)->get(route('pelanggan.pembayaran.qris', $pembayaranBudi))->assertOk();

        // Pelanggan lain tidak bisa membaca maupun mengubah data tersebut.
        $this->actingAs($siti)->get(route('pelanggan.reservasi.show', $reservasiBudi))->assertForbidden();
        $this->actingAs($siti)->get(route('pelanggan.pembayaran.qris', $pembayaranBudi))->assertForbidden();
        $this->actingAs($siti)->post(route('pelanggan.reservasi.bayar', $reservasiBudi))->assertForbidden();
        $this->actingAs($siti)->post(route('pelanggan.pembayaran.simulasi', $pembayaranBudi))->assertForbidden();
        $this->actingAs($siti)->post(route('pelanggan.reservasi.pengajuan', $reservasiBudi), [
            'jenis' => 'pembatalan',
            'alasan' => 'Coba mengubah reservasi orang lain.',
        ])->assertForbidden();

        $this->assertSame('menunggu_pembayaran', $reservasiBudi->fresh()->status_reservasi);
        $this->assertSame('menunggu', $pembayaranBudi->fresh()->status_verifikasi);
        $this->assertSame(0, $reservasiBudi->fresh()->pengajuanPerubahan()->count());
    }

    public function test_csrf_aktif_pada_semua_rute_yang_mengubah_data(): void
    {
        // Grup 'web' Laravel membawa middleware CSRF (PreventRequestForgery).
        // Pengecualian hanya webhook Midtrans yang diatur di bootstrap/app.php.
        $diperiksa = 0;

        foreach (Route::getRoutes() as $route) {
            $metodeUbah = array_values(array_diff($route->methods(), ['GET', 'HEAD', 'OPTIONS']));

            if ($metodeUbah === [] || ! str_starts_with($route->uri(), 'admin') && ! str_starts_with($route->uri(), 'pelanggan') && ! str_starts_with($route->uri(), 'pemilik') && ! str_starts_with($route->uri(), 'daftar') && ! str_starts_with($route->uri(), 'masuk') && ! str_starts_with($route->uri(), 'keluar')) {
                continue;
            }

            $this->assertContains(
                'web',
                $route->gatherMiddleware(),
                'Rute ' . $route->uri() . ' (' . $metodeUbah[0] . ') harus melewati grup web yang terlindungi CSRF.'
            );

            $diperiksa++;
        }

        $this->assertGreaterThan(20, $diperiksa);
    }

    public function test_tidak_ada_lagi_rute_unggah_berkas_bukti_pembayaran(): void
    {
        $namaRute = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => (string) $route->getName())
            ->filter()
            ->reject(fn (string $nama) => str_starts_with($nama, 'storage.'))
            ->values();

        $this->assertFalse($namaRute->contains(fn (string $nama) => str_contains($nama, 'bukti')));
        $this->assertFalse($namaRute->contains(fn (string $nama) => str_contains($nama, 'unggah')));
        $this->assertFalse($namaRute->contains(fn (string $nama) => str_contains($nama, 'upload')));

        $this->actingAs($this->pengguna('budi@futcanza.test'))->get('/pelanggan/reservasi/1/bukti')->assertNotFound();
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
