<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutentikasiDanPeranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pelanggan_dapat_mendaftar_dan_membuat_baris_pelanggan(): void
    {
        $response = $this->post('/daftar', [
            'nama' => 'Rina Wijaya',
            'email' => 'rina@example.com',
            'nomor_telepon' => '081234567899',
            'kata_sandi' => 'rahasia123',
            'kata_sandi_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('lapangan.index'));
        $this->assertAuthenticated();

        $pengguna = Pengguna::where('email', 'rina@example.com')->first();
        $this->assertNotNull($pengguna);
        $this->assertSame('pelanggan', $pengguna->peran);

        $pelanggan = Pelanggan::where('id_pengguna', $pengguna->id_pengguna)->first();
        $this->assertNotNull($pelanggan);
        $this->assertSame('Rina Wijaya', $pelanggan->nama_pelanggan);
        $this->assertSame('081234567899', $pelanggan->nomor_telepon);
    }

    public function test_setiap_peran_diarahkan_ke_halaman_masing_masing_saat_login(): void
    {
        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $this->post('/masuk', ['email' => $admin->email, 'kata_sandi' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->post('/keluar');

        $pemilik = Pengguna::where('peran', 'pemilik')->firstOrFail();
        $this->post('/masuk', ['email' => $pemilik->email, 'kata_sandi' => 'password'])
            ->assertRedirect(route('pemilik.laporan.pendapatan'));
        $this->post('/keluar');

        $pelanggan = Pengguna::where('peran', 'pelanggan')->firstOrFail();
        $this->post('/masuk', ['email' => $pelanggan->email, 'kata_sandi' => 'password'])
            ->assertRedirect(route('lapangan.index'));
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $pelanggan = Pengguna::where('peran', 'pelanggan')->firstOrFail();
        $pelanggan->update(['status_akun' => 'nonaktif']);

        $response = $this->post('/masuk', [
            'email' => $pelanggan->email,
            'kata_sandi' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_akses_lintas_peran_ditolak_dengan_403(): void
    {
        $pelanggan = Pengguna::where('peran', 'pelanggan')->firstOrFail();
        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $pemilik = Pengguna::where('peran', 'pemilik')->firstOrFail();

        $this->actingAs($pelanggan)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($pelanggan)->get('/pemilik/laporan/pendapatan')->assertForbidden();

        $this->actingAs($pemilik)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($pemilik)->get('/pelanggan/reservasi')->assertForbidden();

        $this->actingAs($admin)->get('/pemilik/laporan/pendapatan')->assertForbidden();
        $this->actingAs($admin)->get('/pelanggan/reservasi')->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_masuk_saat_mengakses_rute_terlindungi(): void
    {
        $this->get('/pelanggan/reservasi')->assertRedirect(route('masuk'));
        $this->get('/admin/dashboard')->assertRedirect(route('masuk'));
    }
}
