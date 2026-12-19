<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Reservasi;
use App\Models\RiwayatTransaksi;
use App\Support\Format;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PembayaranService
{
    public function __construct(
        private readonly ReservasiService $reservasiService
    ) {}

    /**
     * Siapkan pembayaran QRIS untuk reservasi. Reservasi tetap berstatus
     * menunggu_pembayaran sampai notifikasi Midtrans menyatakan lunas.
     */
    public function mulaiQris(Reservasi $reservasi, Pengguna $pelanggan, ?string $opsi = null): Pembayaran
    {
        $opsi = $opsi ?: ($reservasi->opsi_pembayaran ?: 'dp');

        if (! in_array($opsi, ['dp', 'lunas'], true)) {
            throw new DomainException('Opsi pembayaran tidak valid.');
        }

        return DB::transaction(function () use ($reservasi, $opsi) {
            $terkunci = Reservasi::where('id_reservasi', $reservasi->id_reservasi)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status_reservasi !== 'menunggu_pembayaran') {
                throw new DomainException('Pembayaran QRIS hanya dapat dimulai saat reservasi menunggu pembayaran.');
            }

            $jumlah = $opsi === 'lunas'
                ? (float) $terkunci->total_biaya
                : (float) $terkunci->nominal_dp;

            $menunggu = Pembayaran::where('id_reservasi', $terkunci->id_reservasi)
                ->where('metode', 'qris')
                ->where('status_verifikasi', 'menunggu')
                ->orderByDesc('id_pembayaran')
                ->get();

            foreach ($menunggu as $lama) {
                if ($lama->jenis === $opsi && abs((float) $lama->jumlah - $jumlah) < 0.01) {
                    return $lama;
                }

                $lama->update([
                    'status_verifikasi' => 'ditolak',
                    'alasan_penolakan' => 'Diganti dengan pembayaran QRIS baru.',
                    'waktu_verifikasi' => now(),
                ]);
            }

            return Pembayaran::create([
                'id_reservasi' => $terkunci->id_reservasi,
                'jenis' => $opsi,
                'metode' => 'qris',
                'jumlah' => $jumlah,
                'bukti_pembayaran' => null,
                'status_verifikasi' => 'menunggu',
                'midtrans_order_id' => $this->buatOrderId($terkunci),
                'waktu_bayar' => now(),
            ]);
        });
    }

    /**
     * Tandai pembayaran QRIS berhasil dan konfirmasi reservasi otomatis.
     */
    public function tandaiLunasQris(Pembayaran $pembayaran, ?string $sumber = null): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $sumber) {
            $terkunci = Pembayaran::where('id_pembayaran', $pembayaran->id_pembayaran)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status_verifikasi === 'disetujui') {
                return $terkunci;
            }

            if ($terkunci->status_verifikasi !== 'menunggu') {
                throw new DomainException('Pembayaran ini sudah diproses sebelumnya.');
            }

            $terkunci->update([
                'status_verifikasi' => 'disetujui',
                'alasan_penolakan' => null,
                'waktu_verifikasi' => now(),
            ]);

            $reservasi = Reservasi::where('id_reservasi', $terkunci->id_reservasi)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($reservasi->status_reservasi, ['menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
                $this->reservasiService->ubahStatus(
                    $reservasi,
                    'dikonfirmasi',
                    null,
                    sprintf(
                        'Pembayaran QRIS %s sebesar %s berhasil diverifikasi otomatis%s.',
                        $terkunci->jenis === 'lunas' ? 'lunas' : 'DP',
                        Format::rupiah($terkunci->jumlah),
                        $sumber ? ' (' . $sumber . ')' : ''
                    )
                );
            }

            return $terkunci->fresh();
        });
    }

    /**
     * Catat pembayaran QRIS yang gagal/kedaluwarsa. Reservasi tetap menunggu
     * pembayaran agar pelanggan dapat membuat QRIS baru.
     */
    public function tandaiGagalQris(Pembayaran $pembayaran, string $alasan): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $alasan) {
            $terkunci = Pembayaran::where('id_pembayaran', $pembayaran->id_pembayaran)
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->status_verifikasi !== 'menunggu') {
                return $terkunci;
            }

            $terkunci->update([
                'status_verifikasi' => 'ditolak',
                'alasan_penolakan' => $alasan,
                'waktu_verifikasi' => now(),
            ]);

            $reservasi = Reservasi::where('id_reservasi', $terkunci->id_reservasi)->first();

            if ($reservasi) {
                RiwayatTransaksi::create([
                    'id_reservasi' => $reservasi->id_reservasi,
                    'id_pengguna' => null,
                    'status_sebelum' => $reservasi->status_reservasi,
                    'status_sesudah' => $reservasi->status_reservasi,
                    'keterangan' => 'Pembayaran QRIS gagal: ' . $alasan,
                    'waktu_perubahan' => now(),
                ]);
            }

            return $terkunci->fresh();
        });
    }

    /**
     * Catat pembayaran tunai langsung oleh admin. Pembayaran tunai dianggap
     * sah saat dicatat sehingga reservasi langsung dikonfirmasi.
     */
    public function catatManual(
        Reservasi $reservasi,
        Pengguna $admin,
        string $jenis,
        string $metode,
        float $jumlah,
        ?string $catatan = null
    ): Pembayaran {
        if (! in_array($jenis, ['dp', 'lunas', 'pelunasan'], true)) {
            throw new DomainException('Jenis pembayaran tidak valid.');
        }

        if ($metode !== 'tunai') {
            throw new DomainException('Pembayaran manual admin hanya mendukung metode tunai.');
        }

        if ($jumlah <= 0) {
            throw new DomainException('Jumlah pembayaran harus lebih dari nol.');
        }

        return DB::transaction(function () use ($reservasi, $admin, $jenis, $metode, $jumlah, $catatan) {
            $terkunci = Reservasi::where('id_reservasi', $reservasi->id_reservasi)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($terkunci->status_reservasi, ['dibatalkan', 'tidak_hadir'], true)) {
                throw new DomainException('Pembayaran tidak dapat dicatat pada reservasi yang sudah dibatalkan atau tidak hadir.');
            }

            if (in_array($jenis, ['dp', 'lunas'], true)) {
                if ($terkunci->status_reservasi !== 'menunggu_pembayaran') {
                    throw new DomainException('DP/lunas hanya dapat dicatat saat reservasi berstatus menunggu pembayaran.');
                }

                $sudahAda = Pembayaran::where('id_reservasi', $terkunci->id_reservasi)
                    ->whereIn('jenis', ['dp', 'lunas'])
                    ->where('status_verifikasi', 'disetujui')
                    ->exists();

                if ($sudahAda) {
                    throw new DomainException('Pembayaran awal untuk reservasi ini sudah pernah dicatat.');
                }

                if ($jenis === 'lunas' && abs($jumlah - (float) $terkunci->total_biaya) > 0.01) {
                    throw new DomainException(sprintf(
                        'Pembayaran lunas harus sebesar total biaya (%s).',
                        Format::rupiah($terkunci->total_biaya)
                    ));
                }

                if ($jenis === 'dp' && $jumlah > (float) $terkunci->total_biaya + 0.01) {
                    throw new DomainException('Jumlah DP tidak boleh melebihi total biaya reservasi.');
                }
            }

            if ($jenis === 'pelunasan') {
                if (! in_array($terkunci->status_reservasi, ['dikonfirmasi', 'selesai'], true)) {
                    throw new DomainException('Pelunasan hanya dapat dicatat setelah DP dikonfirmasi (status Dikonfirmasi/Selesai).');
                }

                $sisa = $terkunci->sisaTagihan();

                if ($sisa <= 0) {
                    throw new DomainException('Reservasi ini sudah lunas.');
                }

                if ($jumlah > $sisa + 0.01) {
                    throw new DomainException(sprintf(
                        'Jumlah pelunasan (%s) melebihi sisa tagihan (%s).',
                        Format::rupiah($jumlah),
                        Format::rupiah($sisa)
                    ));
                }
            }

            $pembayaran = Pembayaran::create([
                'id_reservasi' => $terkunci->id_reservasi,
                'jenis' => $jenis,
                'metode' => $metode,
                'jumlah' => $jumlah,
                'bukti_pembayaran' => null,
                'status_verifikasi' => 'disetujui',
                'id_pemverifikasi' => $admin->id_pengguna,
                'waktu_bayar' => now(),
                'waktu_verifikasi' => now(),
            ]);

            $label = match ($jenis) {
                'dp' => 'DP',
                'lunas' => 'pembayaran lunas',
                default => 'pelunasan',
            };

            $keterangan = sprintf(
                '%s sebesar %s dicatat tunai oleh admin%s.',
                ucfirst($label),
                Format::rupiah($jumlah),
                $catatan ? '. Catatan: ' . trim($catatan) : ''
            );

            if (in_array($jenis, ['dp', 'lunas'], true)) {
                $this->reservasiService->ubahStatus($terkunci, 'dikonfirmasi', $admin, $keterangan);
            } else {
                RiwayatTransaksi::create([
                    'id_reservasi' => $terkunci->id_reservasi,
                    'id_pengguna' => $admin->id_pengguna,
                    'status_sebelum' => $terkunci->status_reservasi,
                    'status_sesudah' => $terkunci->status_reservasi,
                    'keterangan' => $keterangan,
                    'waktu_perubahan' => now(),
                ]);
            }

            return $pembayaran->fresh();
        });
    }

    private function buatOrderId(Reservasi $reservasi): string
    {
        return $reservasi->kode_reservasi . '-' . strtoupper(Str::random(6));
    }
}
