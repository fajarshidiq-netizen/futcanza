<?php

namespace App\Services;

use App\Models\PengajuanPerubahan;
use App\Models\Pengaturan;
use App\Models\Pengguna;
use App\Models\Reservasi;
use App\Models\RiwayatTransaksi;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PengajuanService
{
    public function __construct(
        private readonly ReservasiService $reservasiService,
        private readonly JadwalService $jadwalService
    ) {}

    /**
     * Ajukan pembatalan atau perubahan jadwal oleh pelanggan.
     */
    public function ajukan(Reservasi $reservasi, Pengguna $pelanggan, array $data): PengajuanPerubahan
    {
        return DB::transaction(function () use ($reservasi, $data) {
            $terkunci = Reservasi::where('id_reservasi', $reservasi->id_reservasi)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($terkunci->status_reservasi, Reservasi::STATUS_AKTIF, true)) {
                throw new DomainException('Pengajuan hanya dapat dibuat untuk reservasi yang masih aktif.');
            }

            $adaPengajuanMenunggu = PengajuanPerubahan::where('id_reservasi', $terkunci->id_reservasi)
                ->where('status', 'menunggu')
                ->exists();

            if ($adaPengajuanMenunggu) {
                throw new DomainException('Masih ada pengajuan yang menunggu diproses admin. Tunggu hingga pengajuan tersebut selesai.');
            }

            $batasJam = max(0, (int) Pengaturan::ambil('batas_ajukan_perubahan_jam', 24));
            $waktuMain = Carbon::parse(
                $terkunci->tanggal_main->toDateString() . ' ' . substr($terkunci->jam_mulai, 0, 8)
            );
            $sisaMenit = now()->diffInMinutes($waktuMain, false);

            if ($sisaMenit < $batasJam * 60) {
                throw new DomainException(sprintf(
                    'Pengajuan pembatalan/perubahan hanya dapat dilakukan minimal %d jam sebelum jadwal main.',
                    $batasJam
                ));
            }

            $jenis = $data['jenis'];
            $tanggalBaru = null;
            $jamMulaiBaru = null;
            $jamSelesaiBaru = null;

            if ($jenis === 'perubahan_jadwal') {
                $tanggalBaru = Carbon::parse($data['tanggal_baru'])->toDateString();
                $jamMulaiBaru = substr($data['jam_mulai_baru'], 0, 5);
                $lamaSewa = max(1, (int) $terkunci->lama_sewa);

                $waktu = $this->jadwalService->validasiDanCekBentrok(
                    $terkunci->lapangan,
                    $tanggalBaru,
                    $jamMulaiBaru,
                    $lamaSewa,
                    $terkunci->id_reservasi
                );

                $tanggalBaru = $waktu['tanggal_main'];
                $jamMulaiBaru = $waktu['jam_mulai'];
                $jamSelesaiBaru = $waktu['jam_selesai'];
            }

            return PengajuanPerubahan::create([
                'id_reservasi' => $terkunci->id_reservasi,
                'jenis' => $jenis,
                'tanggal_baru' => $tanggalBaru,
                'jam_mulai_baru' => $jamMulaiBaru,
                'jam_selesai_baru' => $jamSelesaiBaru,
                'alasan' => trim($data['alasan']),
                'status' => 'menunggu',
                'waktu_pengajuan' => now(),
            ]);
        });
    }

    /**
     * Setujui pengajuan. Pembatalan mengubah status reservasi menjadi dibatalkan;
     * perubahan jadwal memakai ReservasiService::ubahJadwal agar cek bentrok tetap berlaku.
     */
    public function setujui(PengajuanPerubahan $pengajuan, Pengguna $admin): PengajuanPerubahan
    {
        return DB::transaction(function () use ($pengajuan, $admin) {
            $terkunci = PengajuanPerubahan::where('id_pengajuan', $pengajuan->id_pengajuan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status !== 'menunggu') {
                throw new DomainException('Pengajuan ini sudah diproses sebelumnya.');
            }

            $reservasi = Reservasi::where('id_reservasi', $terkunci->id_reservasi)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($reservasi->status_reservasi, Reservasi::STATUS_AKTIF, true)) {
                throw new DomainException('Reservasi sudah tidak aktif sehingga pengajuan tidak dapat disetujui.');
            }

            if ($terkunci->jenis === 'pembatalan') {
                $this->reservasiService->ubahStatus(
                    $reservasi,
                    'dibatalkan',
                    $admin,
                    'Pengajuan pembatalan disetujui. Alasan pelanggan: ' . $terkunci->alasan
                );
            } else {
                $this->reservasiService->ubahJadwal(
                    $reservasi,
                    $reservasi->lapangan,
                    $terkunci->tanggal_baru->toDateString(),
                    $terkunci->jam_mulai_baru,
                    max(1, (int) $reservasi->lama_sewa),
                    $admin,
                    'Pengajuan perubahan jadwal disetujui. Alasan pelanggan: ' . $terkunci->alasan
                );
            }

            $terkunci->update([
                'status' => 'disetujui',
                'id_pemroses' => $admin->id_pengguna,
                'waktu_diproses' => now(),
            ]);

            return $terkunci->fresh(['reservasi', 'pemroses']);
        });
    }

    /**
     * Tolak pengajuan tanpa mengubah status reservasi, tetapi catat alasannya pada riwayat.
     */
    public function tolak(PengajuanPerubahan $pengajuan, Pengguna $admin, string $alasan): PengajuanPerubahan
    {
        $alasan = trim($alasan);

        if ($alasan === '') {
            throw new DomainException('Alasan penolakan wajib diisi.');
        }

        return DB::transaction(function () use ($pengajuan, $admin, $alasan) {
            $terkunci = PengajuanPerubahan::where('id_pengajuan', $pengajuan->id_pengajuan)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status !== 'menunggu') {
                throw new DomainException('Pengajuan ini sudah diproses sebelumnya.');
            }

            $reservasi = Reservasi::where('id_reservasi', $terkunci->id_reservasi)
                ->lockForUpdate()
                ->firstOrFail();

            $terkunci->update([
                'status' => 'ditolak',
                'id_pemroses' => $admin->id_pengguna,
                'waktu_diproses' => now(),
            ]);

            RiwayatTransaksi::create([
                'id_reservasi' => $reservasi->id_reservasi,
                'id_pengguna' => $admin->id_pengguna,
                'status_sebelum' => $reservasi->status_reservasi,
                'status_sesudah' => $reservasi->status_reservasi,
                'keterangan' => sprintf(
                    'Pengajuan %s ditolak. Alasan admin: %s',
                    $terkunci->jenis === 'pembatalan' ? 'pembatalan' : 'perubahan jadwal',
                    $alasan
                ),
                'waktu_perubahan' => now(),
            ]);

            return $terkunci->fresh(['reservasi', 'pemroses']);
        });
    }
}
