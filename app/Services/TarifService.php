<?php

namespace App\Services;

use App\Models\Lapangan;
use App\Models\Pengaturan;
use App\Models\Tarif;
use DomainException;
use Illuminate\Support\Carbon;

class TarifService
{
    /**
     * Hitung rincian tarif per jam, total biaya, dan nominal DP untuk rentang sewa.
     *
     * @return array{
     *     jam_mulai: string,
     *     jam_selesai: string,
     *     rincian: array<int, array{jam_mulai: string, jam_selesai: string, kategori_jam: string, tarif_diterapkan: float}>,
     *     total_biaya: float,
     *     persentase_dp: int,
     *     nominal_dp: float
     * }
     */
    public function hitungRincian(Lapangan $lapangan, string $jamMulai, int $lamaSewa): array
    {
        if ($lamaSewa <= 0) {
            throw new DomainException('Lama sewa minimal 1 jam.');
        }

        $tarifList = Tarif::where('id_lapangan', $lapangan->id_lapangan)
            ->orderBy('jam_mulai')
            ->get();

        $waktuMulai = Carbon::createFromFormat('H:i', substr($jamMulai, 0, 5));
        $rincian = [];
        $totalBiaya = 0.0;

        for ($i = 0; $i < $lamaSewa; $i++) {
            $slotAwal = $waktuMulai->copy()->addHours($i);
            $slotAkhir = $slotAwal->copy()->addHour();

            $awalStr = $slotAwal->format('H:i:s');
            $akhirStr = $slotAkhir->format('H:i:s');

            $tarifCocok = $tarifList->first(function (Tarif $tarif) use ($awalStr, $akhirStr) {
                return $tarif->jam_mulai <= $awalStr && $tarif->jam_selesai >= $akhirStr;
            });

            if (! $tarifCocok) {
                throw new DomainException(
                    sprintf(
                        'Tarif belum tersedia untuk jam %s–%s pada %s.',
                        $slotAwal->format('H:i'),
                        $slotAkhir->format('H:i'),
                        $lapangan->nama_lapangan
                    )
                );
            }

            $nominal = (float) $tarifCocok->tarif_per_jam;
            $totalBiaya += $nominal;

            $rincian[] = [
                'jam_mulai' => $awalStr,
                'jam_selesai' => $akhirStr,
                'kategori_jam' => $tarifCocok->kategori_jam,
                'tarif_diterapkan' => $nominal,
            ];
        }

        $persentaseDp = (int) Pengaturan::ambil('persentase_dp', 30);
        $persentaseDp = max(0, min(100, $persentaseDp));
        $nominalDp = round($totalBiaya * $persentaseDp / 100, 0);
        $nominalDp = min($totalBiaya, $nominalDp);

        $jamSelesai = $waktuMulai->copy()->addHours($lamaSewa)->format('H:i:s');

        return [
            'jam_mulai' => $waktuMulai->format('H:i:s'),
            'jam_selesai' => $jamSelesai,
            'rincian' => $rincian,
            'total_biaya' => $totalBiaya,
            'persentase_dp' => $persentaseDp,
            'nominal_dp' => $nominalDp,
        ];
    }

    /**
     * Periksa apakah rentang jam tarif bertumpangan dengan tarif lain di lapangan yang sama.
     */
    public function adaTumpangTindih(int $idLapangan, string $jamMulai, string $jamSelesai, ?int $kecualiIdTarif = null): bool
    {
        return Tarif::where('id_lapangan', $idLapangan)
            ->when($kecualiIdTarif, fn ($q) => $q->where('id_tarif', '!=', $kecualiIdTarif))
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->exists();
    }
}
