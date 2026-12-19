<?php

namespace App\Services;

use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Reservasi;
use App\Models\RincianReservasi;
use App\Models\RiwayatTransaksi;
use App\Support\Format;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReservasiService
{
    public function __construct(
        private readonly JadwalService $jadwalService,
        private readonly TarifService $tarifService
    ) {}

    /**
     * Buat reservasi baru dalam transaksi DB dengan lockForUpdate dan catat riwayat.
     */
    public function buatReservasi(
        Lapangan $lapangan,
        Pelanggan $pelanggan,
        Pengguna $pembuat,
        string $tanggalMain,
        string $jamMulai,
        int $lamaSewa,
        string $statusAwal = 'menunggu_pembayaran',
        string $keteranganAwal = 'Reservasi dibuat',
        bool $ketatWaktuSekarang = true,
        string $opsiPembayaran = 'dp'
    ): Reservasi {
        return DB::transaction(function () use (
            $lapangan,
            $pelanggan,
            $pembuat,
            $tanggalMain,
            $jamMulai,
            $lamaSewa,
            $statusAwal,
            $keteranganAwal,
            $ketatWaktuSekarang,
            $opsiPembayaran
        ) {
            $waktu = $this->jadwalService->validasiDanCekBentrok(
                $lapangan,
                $tanggalMain,
                $jamMulai,
                $lamaSewa,
                null,
                $ketatWaktuSekarang
            );

            $hitung = $this->tarifService->hitungRincian($lapangan, $waktu['jam_mulai'], $lamaSewa);

            $reservasi = Reservasi::create([
                'kode_reservasi' => $this->generateKodeUnik(),
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'id_lapangan' => $lapangan->id_lapangan,
                'tanggal_main' => $waktu['tanggal_main'],
                'jam_mulai' => $waktu['jam_mulai'],
                'jam_selesai' => $waktu['jam_selesai'],
                'lama_sewa' => $lamaSewa,
                'total_biaya' => $hitung['total_biaya'],
                'nominal_dp' => $hitung['nominal_dp'],
                'opsi_pembayaran' => $opsiPembayaran === 'lunas' ? 'lunas' : 'dp',
                'batas_waktu_bayar' => null,
                'status_reservasi' => $statusAwal,
                'id_pembuat' => $pembuat->id_pengguna,
            ]);

            foreach ($hitung['rincian'] as $baris) {
                RincianReservasi::create([
                    'id_reservasi' => $reservasi->id_reservasi,
                    'jam_mulai' => $baris['jam_mulai'],
                    'kategori_jam' => $baris['kategori_jam'],
                    'tarif_diterapkan' => $baris['tarif_diterapkan'],
                ]);
            }

            RiwayatTransaksi::create([
                'id_reservasi' => $reservasi->id_reservasi,
                'id_pengguna' => $pembuat->id_pengguna,
                'status_sebelum' => null,
                'status_sesudah' => $statusAwal,
                'keterangan' => $keteranganAwal,
                'waktu_perubahan' => now(),
            ]);

            return $reservasi->load(['lapangan', 'pelanggan', 'rincian', 'riwayatTransaksi']);
        });
    }

    /**
     * Ubah status reservasi dan catat ke riwayat_transaksi.
     */
    public function ubahStatus(
        Reservasi $reservasi,
        string $statusBaru,
        ?Pengguna $pelaku,
        ?string $keterangan = null
    ): Reservasi {
        return DB::transaction(function () use ($reservasi, $statusBaru, $pelaku, $keterangan) {
            $terkunci = Reservasi::where('id_reservasi', $reservasi->id_reservasi)
                ->lockForUpdate()
                ->firstOrFail();

            $statusSebelum = $terkunci->status_reservasi;

            if ($statusBaru === 'tidak_hadir' && $statusSebelum !== 'tidak_hadir') {
                $pelanggan = Pelanggan::where('id_pelanggan', $terkunci->id_pelanggan)
                    ->lockForUpdate()
                    ->first();

                if ($pelanggan) {
                    $pelanggan->increment('jumlah_tidak_hadir');

                    $ambang = max(1, (int) Pengaturan::ambil('ambang_sering_tidak_hadir', 3));

                    if ((int) $pelanggan->fresh()->jumlah_tidak_hadir >= $ambang) {
                        $pelanggan->update(['sering_tidak_hadir' => true]);
                    }
                }
            }

            $terkunci->status_reservasi = $statusBaru;
            $terkunci->save();

            RiwayatTransaksi::create([
                'id_reservasi' => $terkunci->id_reservasi,
                'id_pengguna' => $pelaku?->id_pengguna,
                'status_sebelum' => $statusSebelum,
                'status_sesudah' => $statusBaru,
                'keterangan' => $keterangan,
                'waktu_perubahan' => now(),
            ]);

            return $terkunci->fresh(['lapangan', 'pelanggan', 'rincian', 'riwayatTransaksi']);
        });
    }

    /**
     * Ubah jadwal reservasi oleh admin dengan cek bentrok dan pencatatan riwayat.
     */
    public function ubahJadwal(
        Reservasi $reservasi,
        Lapangan $lapanganBaru,
        string $tanggalBaru,
        string $jamMulaiBaru,
        int $lamaSewaBaru,
        Pengguna $pelaku,
        string $alasan
    ): Reservasi {
        return DB::transaction(function () use (
            $reservasi,
            $lapanganBaru,
            $tanggalBaru,
            $jamMulaiBaru,
            $lamaSewaBaru,
            $pelaku,
            $alasan
        ) {
            $terkunci = Reservasi::where('id_reservasi', $reservasi->id_reservasi)
                ->lockForUpdate()
                ->firstOrFail();

            $waktu = $this->jadwalService->validasiDanCekBentrok(
                $lapanganBaru,
                $tanggalBaru,
                $jamMulaiBaru,
                $lamaSewaBaru,
                $terkunci->id_reservasi,
                false
            );

            $hitung = $this->tarifService->hitungRincian($lapanganBaru, $waktu['jam_mulai'], $lamaSewaBaru);

            $nominalDp = $terkunci->status_reservasi === 'menunggu_pembayaran'
                ? $hitung['nominal_dp']
                : min((float) $terkunci->nominal_dp, $hitung['total_biaya']);

            $jadwalLama = sprintf(
                '%s %s (%s-%s)',
                $terkunci->lapangan?->nama_lapangan ?? ('Lapangan #' . $terkunci->id_lapangan),
                Format::tanggal($terkunci->tanggal_main),
                Format::jam($terkunci->jam_mulai),
                Format::jam($terkunci->jam_selesai)
            );

            $terkunci->update([
                'id_lapangan' => $lapanganBaru->id_lapangan,
                'tanggal_main' => $waktu['tanggal_main'],
                'jam_mulai' => $waktu['jam_mulai'],
                'jam_selesai' => $waktu['jam_selesai'],
                'lama_sewa' => $lamaSewaBaru,
                'total_biaya' => $hitung['total_biaya'],
                'nominal_dp' => $nominalDp,
            ]);

            RincianReservasi::where('id_reservasi', $terkunci->id_reservasi)->delete();
            foreach ($hitung['rincian'] as $baris) {
                RincianReservasi::create([
                    'id_reservasi' => $terkunci->id_reservasi,
                    'jam_mulai' => $baris['jam_mulai'],
                    'kategori_jam' => $baris['kategori_jam'],
                    'tarif_diterapkan' => $baris['tarif_diterapkan'],
                ]);
            }

            // Nominal bisa berubah setelah jadwal diubah; QRIS lama tidak boleh dipakai lagi.
            Pembayaran::where('id_reservasi', $terkunci->id_reservasi)
                ->where('metode', 'qris')
                ->where('status_verifikasi', 'menunggu')
                ->update([
                    'status_verifikasi' => 'ditolak',
                    'alasan_penolakan' => 'Jadwal reservasi berubah. Silakan buat pembayaran QRIS baru.',
                    'waktu_verifikasi' => now(),
                ]);

            RiwayatTransaksi::create([
                'id_reservasi' => $terkunci->id_reservasi,
                'id_pengguna' => $pelaku->id_pengguna,
                'status_sebelum' => $terkunci->status_reservasi,
                'status_sesudah' => $terkunci->status_reservasi,
                'keterangan' => "Ubah jadwal dari {$jadwalLama}. Alasan: {$alasan}",
                'waktu_perubahan' => now(),
            ]);

            return $terkunci->fresh(['lapangan', 'pelanggan', 'rincian', 'riwayatTransaksi']);
        });
    }

    private function generateKodeUnik(): string
    {
        do {
            $kode = 'FTC-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
        } while (Reservasi::where('kode_reservasi', $kode)->exists());

        return $kode;
    }
}
