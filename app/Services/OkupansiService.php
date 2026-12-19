<?php

namespace App\Services;

use App\Models\Lapangan;
use App\Models\Reservasi;
use App\Support\Format;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OkupansiService
{
    public const STATUS_TERPAKAI = ['dikonfirmasi', 'selesai'];

    public const VERSI_CACHE = 'futcanza:laporan:versi';

    /**
     * Laporan okupansi per lapangan, tren harian, dan trafik per jam.
     * Hasil di-cache lima menit dan otomatis kedaluwarsa saat data berubah.
     */
    public function laporan(Carbon|string $mulai, Carbon|string $selesai): array
    {
        $awal = Carbon::parse($mulai)->startOfDay();
        $akhir = Carbon::parse($selesai)->startOfDay();
        $versi = (int) Cache::get(self::VERSI_CACHE, 1);

        $kunci = sprintf(
            'futcanza:okupansi:%d:%s:%s',
            $versi,
            $awal->toDateString(),
            $akhir->toDateString()
        );

        return Cache::remember($kunci, now()->addMinutes(5), fn () => $this->hitung($awal, $akhir));
    }

    public static function segarkanCache(): void
    {
        Cache::forever(self::VERSI_CACHE, ((int) Cache::get(self::VERSI_CACHE, 1)) + 1);
    }

    private function hitung(Carbon $awal, Carbon $akhir): array
    {
        $tanggalMulai = $awal->toDateString();
        $tanggalSelesai = $akhir->toDateString();

        $daftarTanggal = [];
        for ($kursor = $awal->copy(); $kursor->lte($akhir); $kursor->addDay()) {
            $daftarTanggal[] = $kursor->toDateString();
        }

        $daftarLapangan = Lapangan::with('jamOperasional')
            ->orderBy('nama_lapangan')
            ->get();

        $menitTersediaPerLapangan = [];
        $menitTersediaHarian = array_fill_keys($daftarTanggal, 0);
        $jamBukaMinimum = null;
        $jamTutupMaksimum = null;

        foreach ($daftarLapangan as $lapangan) {
            $petaJam = $lapangan->jamOperasional->keyBy('hari');
            $totalMenit = 0;

            foreach ($daftarTanggal as $tanggal) {
                $hari = Format::hariDariTanggal($tanggal);
                $jam = $petaJam->get($hari);

                if (! $jam) {
                    continue;
                }

                $menit = $this->selisihMenit($jam->jam_buka, $jam->jam_tutup);
                $totalMenit += $menit;
                $menitTersediaHarian[$tanggal] += $menit;

                $buka = (int) substr((string) $jam->jam_buka, 0, 2);
                $tutup = (int) ceil(((int) substr((string) $jam->jam_tutup, 0, 2)) + ((int) substr((string) $jam->jam_tutup, 3, 2) / 60));

                $jamBukaMinimum = $jamBukaMinimum === null ? $buka : min($jamBukaMinimum, $buka);
                $jamTutupMaksimum = $jamTutupMaksimum === null ? $tutup : max($jamTutupMaksimum, $tutup);
            }

            $menitTersediaPerLapangan[$lapangan->id_lapangan] = $totalMenit;
        }

        $terpakaiPerLapangan = Reservasi::query()
            ->whereIn('status_reservasi', self::STATUS_TERPAKAI)
            ->whereBetween('tanggal_main', [$tanggalMulai, $tanggalSelesai])
            ->selectRaw('id_lapangan, COUNT(*) as jumlah_reservasi, SUM(TIMESTAMPDIFF(MINUTE, jam_mulai, jam_selesai)) as total_menit')
            ->groupBy('id_lapangan')
            ->get()
            ->keyBy('id_lapangan');

        $terpakaiHarian = Reservasi::query()
            ->whereIn('status_reservasi', self::STATUS_TERPAKAI)
            ->whereBetween('tanggal_main', [$tanggalMulai, $tanggalSelesai])
            ->selectRaw('tanggal_main, SUM(TIMESTAMPDIFF(MINUTE, jam_mulai, jam_selesai)) as total_menit')
            ->groupBy('tanggal_main')
            ->get()
            ->keyBy(fn ($baris) => Carbon::parse($baris->tanggal_main)->toDateString());

        $totalMenitTerpakai = 0;
        $totalMenitTersedia = 0;
        $perLapangan = [];

        foreach ($daftarLapangan as $lapangan) {
            $baris = $terpakaiPerLapangan->get($lapangan->id_lapangan);
            $menitTerpakai = (int) ($baris?->total_menit ?? 0);
            $menitTersedia = (int) ($menitTersediaPerLapangan[$lapangan->id_lapangan] ?? 0);

            $totalMenitTerpakai += $menitTerpakai;
            $totalMenitTersedia += $menitTersedia;

            $perLapangan[] = [
                'id_lapangan' => $lapangan->id_lapangan,
                'nama_lapangan' => $lapangan->nama_lapangan,
                'status_lapangan' => $lapangan->status,
                'jam_terpakai' => round($menitTerpakai / 60, 2),
                'jam_tersedia' => round($menitTersedia / 60, 2),
                'jumlah_reservasi' => (int) ($baris?->jumlah_reservasi ?? 0),
                'okupansi_persen' => $this->persentase($menitTerpakai, $menitTersedia),
            ];
        }

        $trenHarian = [];
        foreach ($daftarTanggal as $tanggal) {
            $menitTerpakai = (int) ($terpakaiHarian->get($tanggal)?->total_menit ?? 0);
            $menitTersedia = (int) ($menitTersediaHarian[$tanggal] ?? 0);

            $trenHarian[] = [
                'tanggal' => $tanggal,
                'label' => Format::tanggal($tanggal),
                'jam_terpakai' => round($menitTerpakai / 60, 2),
                'jam_tersedia' => round($menitTersedia / 60, 2),
                'okupansi_persen' => $this->persentase($menitTerpakai, $menitTersedia),
            ];
        }

        $trafikJam = $this->hitungTrafikJam($tanggalMulai, $tanggalSelesai, $jamBukaMinimum, $jamTutupMaksimum);
        $totalSesi = array_sum(array_column($trafikJam, 'jumlah'));

        $palingRamai = null;
        $palingSepi = null;

        if ($trafikJam !== [] && $totalSesi > 0) {
            $jumlah = array_column($trafikJam, 'jumlah');
            $tertinggi = max($jumlah);
            $terendah = min($jumlah);

            $palingRamai = $this->cariJamPertama($trafikJam, $tertinggi);
            $palingSepi = $this->cariJamPertama($trafikJam, $terendah);
        }

        return [
            'mulai' => $tanggalMulai,
            'selesai' => $tanggalSelesai,
            'jumlah_hari' => count($daftarTanggal),
            'jam_terpakai' => round($totalMenitTerpakai / 60, 2),
            'jam_tersedia' => round($totalMenitTersedia / 60, 2),
            'okupansi_persen' => $this->persentase($totalMenitTerpakai, $totalMenitTersedia),
            'per_lapangan' => $perLapangan,
            'tren_harian' => $trenHarian,
            'trafik_jam' => $trafikJam,
            'total_sesi' => $totalSesi,
            'jam_paling_ramai' => $palingRamai,
            'jam_paling_sepi' => $palingSepi,
        ];
    }

    private function hitungTrafikJam(
        string $tanggalMulai,
        string $tanggalSelesai,
        ?int $jamBukaMinimum,
        ?int $jamTutupMaksimum
    ): array {
        if ($jamBukaMinimum === null || $jamTutupMaksimum === null || $jamTutupMaksimum <= $jamBukaMinimum) {
            return [];
        }

        $sesiPerJam = DB::table('rincian_reservasi as r')
            ->join('reservasi as res', 'res.id_reservasi', '=', 'r.id_reservasi')
            ->whereIn('res.status_reservasi', self::STATUS_TERPAKAI)
            ->whereBetween('res.tanggal_main', [$tanggalMulai, $tanggalSelesai])
            ->selectRaw('HOUR(r.jam_mulai) as jam, COUNT(*) as jumlah')
            ->groupByRaw('HOUR(r.jam_mulai)')
            ->get()
            ->mapWithKeys(fn ($baris) => [(int) $baris->jam => (int) $baris->jumlah]);

        $trafik = [];
        for ($jam = $jamBukaMinimum; $jam < $jamTutupMaksimum; $jam++) {
            $trafik[] = [
                'jam' => sprintf('%02d:00', $jam),
                'jumlah' => $sesiPerJam->get($jam, 0),
            ];
        }

        return $trafik;
    }

    private function cariJamPertama(array $trafik, int $jumlah): array
    {
        foreach ($trafik as $baris) {
            if ($baris['jumlah'] === $jumlah) {
                return $baris;
            }
        }

        return ['jam' => '-', 'jumlah' => $jumlah];
    }

    private function selisihMenit(string $buka, string $tutup): int
    {
        $detik = strtotime("1970-01-01 {$tutup}") - strtotime("1970-01-01 {$buka}");

        return max(0, (int) round($detik / 60));
    }

    private function persentase(int $menitTerpakai, int $menitTersedia): float
    {
        if ($menitTersedia <= 0) {
            return 0.0;
        }

        return round(($menitTerpakai / $menitTersedia) * 100, 1);
    }
}
