<?php

namespace Database\Seeders;

use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Reservasi;
use App\Models\RincianReservasi;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data demo opsional untuk mengisi dashboard dan laporan pemilik.
 *
 * Tidak dipanggil dari DatabaseSeeder agar pengujian tetap bersih.
 * Jalankan manual: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // DemoSeeder hanya untuk lingkungan pengembangan/pengujian. Data reservasi
        // produksi harus berasal dari pelanggan (atau dibuat manual oleh admin).
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoSeeder dinonaktifkan di luar lingkungan lokal/testing. Tidak ada reservasi demo yang dibuat.');

            return;
        }

        if (Reservasi::where('kode_reservasi', 'like', 'DEMO-%')->exists()) {
            $this->command?->info('Data demo sudah ada. Hapus reservasi berawalan DEMO- bila ingin membuat ulang.');

            return;
        }

        $admin = Pengguna::where('peran', 'admin')->firstOrFail();
        $daftarPelanggan = Pelanggan::orderBy('id_pelanggan')->get();
        $daftarLapangan = Lapangan::with('jamOperasional')->orderBy('id_lapangan')->get();

        if ($daftarPelanggan->isEmpty() || $daftarLapangan->isEmpty()) {
            $this->command?->warn('Jalankan DatabaseSeeder terlebih dahulu (lapangan dan pelanggan belum ada).');

            return;
        }

        $terisi = [];
        $nomor = 0;
        $hariIni = now()->startOfDay();
        $mulaiHari = $hariIni->copy()->subDays(89);

        for ($hari = 0; $hari < 90; $hari++) {
            $tanggal = $mulaiHari->copy()->addDays($hari);
            $hariMinggu = (int) $tanggal->dayOfWeekIso; // 1 Senin, 7 Minggu
            $akhirPekan = $hariMinggu >= 6;

            // Akhir pekan lebih ramai, hari kerja tetap ada beberapa sesi.
            $jumlahSesi = $akhirPekan ? random_int(3, 5) : random_int(1, 3);

            for ($sesi = 0; $sesi < $jumlahSesi; $sesi++) {
                $lapangan = $daftarLapangan->random();
                $jamMulai = $akhirPekan ? random_int(9, 20) : random_int(15, 20);
                $lamaSewa = random_int(1, 2) === 1 ? 1 : 2;

                if ($jamMulai + $lamaSewa > 22) {
                    $lamaSewa = 1;
                }

                $bentrok = false;
                for ($jam = $jamMulai; $jam < $jamMulai + $lamaSewa; $jam++) {
                    if (isset($terisi[$lapangan->id_lapangan][$tanggal->toDateString()][$jam])) {
                        $bentrok = true;
                        break;
                    }
                }

                if ($bentrok) {
                    continue;
                }

                for ($jam = $jamMulai; $jam < $jamMulai + $lamaSewa; $jam++) {
                    $terisi[$lapangan->id_lapangan][$tanggal->toDateString()][$jam] = true;
                }

                $pelanggan = $daftarPelanggan->random();
                $jamSelesai = $jamMulai + $lamaSewa;
                $waktuMulai = $tanggal->copy()->setTime($jamMulai, 0);
                $sudahLewat = $waktuMulai->lt(now());

                $undian = random_int(1, 100);
                if ($sudahLewat) {
                    $status = match (true) {
                        $undian <= 78 => 'selesai',
                        $undian <= 92 => 'dikonfirmasi',
                        $undian <= 97 => 'dibatalkan',
                        default => 'tidak_hadir',
                    };
                } else {
                    $status = match (true) {
                        $undian <= 60 => 'dikonfirmasi',
                        $undian <= 80 => 'menunggu_pembayaran',
                        default => 'menunggu_verifikasi',
                    };
                }

                $jamBiasa = $jamMulai >= 8 && $jamMulai < 17;
                $tarif = $jamBiasa ? 100000 : 150000;
                $total = $tarif * $lamaSewa;
                $opsi = random_int(1, 100) <= 55 ? 'dp' : 'lunas';
                $nominalDp = (int) round($total * 0.3);

                $reservasi = Reservasi::create([
                    'kode_reservasi' => sprintf('DEMO-%03d-%s', ++$nomor, strtoupper(substr((string) $lapangan->id_lapangan, 0, 1)) . random_int(10, 99)),
                    'id_pelanggan' => $pelanggan->id_pelanggan,
                    'id_lapangan' => $lapangan->id_lapangan,
                    'tanggal_main' => $tanggal->toDateString(),
                    'jam_mulai' => sprintf('%02d:00:00', $jamMulai),
                    'jam_selesai' => sprintf('%02d:00:00', $jamSelesai),
                    'lama_sewa' => $lamaSewa,
                    'total_biaya' => $total,
                    'nominal_dp' => $nominalDp,
                    'opsi_pembayaran' => $opsi,
                    'batas_waktu_bayar' => null,
                    'status_reservasi' => $status,
                    'id_pembuat' => $admin->id_pengguna,
                ]);

                $reservasi->forceFill([
                    'waktu_dibuat' => $waktuMulai->copy()->subDays(random_int(1, 7)),
                ])->save();

                for ($jam = $jamMulai; $jam < $jamSelesai; $jam++) {
                    RincianReservasi::create([
                        'id_reservasi' => $reservasi->id_reservasi,
                        'jam_mulai' => sprintf('%02d:00:00', $jam),
                        'kategori_jam' => $jam >= 17 ? 'sibuk' : 'biasa',
                        'tarif_diterapkan' => $tarif,
                    ]);
                }

                $statusLunas = in_array($status, ['dikonfirmasi', 'selesai', 'tidak_hadir'], true);
                $waktuBayar = $waktuMulai->copy()->subHours(random_int(2, 30));
                if ($waktuBayar->isFuture()) {
                    $waktuBayar = now()->subMinutes(random_int(10, 120));
                }

                $buatPembayaran = $statusLunas
                    || $status === 'menunggu_verifikasi'
                    || ($status === 'dibatalkan' && random_int(1, 100) <= 50);

                if ($buatPembayaran) {
                    $statusVerifikasi = $status === 'menunggu_verifikasi' ? 'menunggu' : 'disetujui';
                    $terbayar = $statusVerifikasi === 'disetujui' && $opsi === 'lunas'
                        ? $total
                        : $nominalDp;

                    Pembayaran::create([
                        'id_reservasi' => $reservasi->id_reservasi,
                        'jenis' => $opsi === 'lunas' && $statusVerifikasi === 'disetujui' ? 'lunas' : 'dp',
                        'metode' => random_int(1, 100) <= 70 ? 'qris' : 'tunai',
                        'jumlah' => $terbayar,
                        'bukti_pembayaran' => null,
                        'status_verifikasi' => $statusVerifikasi,
                        'waktu_verifikasi' => $statusVerifikasi === 'disetujui' ? $waktuBayar->copy()->addMinutes(random_int(1, 20)) : null,
                        'id_pemverifikasi' => $statusVerifikasi === 'disetujui' ? $admin->id_pengguna : null,
                    ])->forceFill([
                        'waktu_bayar' => $waktuBayar,
                    ])->save();
                }
            }
        }

        $jumlah = Reservasi::where('kode_reservasi', 'like', 'DEMO-%')->count();
        $this->command?->info("{$jumlah} reservasi demo dibuat untuk 90 hari terakhir.");
    }
}
