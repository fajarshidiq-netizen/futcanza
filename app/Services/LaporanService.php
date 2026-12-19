<?php

namespace App\Services;

use App\Models\Lapangan;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LaporanService
{
    public function __construct(
        private readonly OkupansiService $okupansiService
    ) {}

    /**
     * Pendapatan dihitung dari pembayaran berstatus disetujui, memakai waktu
     * verifikasi (atau waktu bayar bila belum tercatat) sebagai tanggal transaksi.
     */
    public function ringkasanPendapatan(Carbon|string $mulai, Carbon|string $selesai): array
    {
        $awal = Carbon::parse($mulai)->startOfDay();
        $akhir = Carbon::parse($selesai)->startOfDay();
        $query = $this->queryPembayaranDisetujui($awal, $akhir);

        $total = (float) (clone $query)->sum('jumlah');
        $jumlahTransaksi = (clone $query)->count();

        $perMetode = ['qris' => 0.0, 'tunai' => 0.0, 'transfer' => 0.0];
        $perMetodeRaw = (clone $query)
            ->selectRaw('metode, SUM(jumlah) as total')
            ->groupBy('metode')
            ->get();

        foreach ($perMetodeRaw as $baris) {
            $perMetode[$baris->metode] = (float) $baris->total;
        }

        $harianRows = (clone $query)
            ->selectRaw('DATE(COALESCE(waktu_verifikasi, waktu_bayar)) as tanggal, SUM(jumlah) as total, COUNT(*) as jumlah_transaksi')
            ->groupByRaw('DATE(COALESCE(waktu_verifikasi, waktu_bayar))')
            ->orderBy('tanggal')
            ->get()
            ->mapWithKeys(fn ($baris) => [Carbon::parse($baris->tanggal)->toDateString() => $baris]);

        $bulananRows = (clone $query)
            ->selectRaw("DATE_FORMAT(COALESCE(waktu_verifikasi, waktu_bayar), '%Y-%m') as bulan, SUM(jumlah) as total, COUNT(*) as jumlah_transaksi")
            ->groupByRaw("DATE_FORMAT(COALESCE(waktu_verifikasi, waktu_bayar), '%Y-%m')")
            ->orderBy('bulan')
            ->get()
            ->keyBy('bulan');

        $harian = [];
        for ($kursor = $awal->copy(); $kursor->lte($akhir); $kursor->addDay()) {
            $tanggal = $kursor->toDateString();
            $baris = $harianRows->get($tanggal);

            $harian[] = [
                'tanggal' => $tanggal,
                'label' => Format::tanggal($tanggal),
                'total' => (float) ($baris->total ?? 0),
                'jumlah_transaksi' => (int) ($baris->jumlah_transaksi ?? 0),
            ];
        }

        $bulanan = [];
        $kursorBulan = $awal->copy()->startOfMonth();
        $akhirBulan = $akhir->copy()->startOfMonth();

        while ($kursorBulan->lte($akhirBulan)) {
            $bulan = $kursorBulan->format('Y-m');
            $baris = $bulananRows->get($bulan);

            $bulanan[] = [
                'bulan' => $bulan,
                'label' => Format::bulanTahun($kursorBulan),
                'total' => (float) ($baris->total ?? 0),
                'jumlah_transaksi' => (int) ($baris->jumlah_transaksi ?? 0),
            ];

            $kursorBulan->addMonth();
        }

        return [
            'mulai' => $awal->toDateString(),
            'selesai' => $akhir->toDateString(),
            'total' => $total,
            'jumlah_transaksi' => $jumlahTransaksi,
            'rata_rata' => $jumlahTransaksi > 0 ? round($total / $jumlahTransaksi, 2) : 0.0,
            'per_metode' => $perMetode,
            'harian' => $harian,
            'bulanan' => $bulanan,
        ];
    }

    public function ringkasanReservasi(Carbon|string $mulai, Carbon|string $selesai): array
    {
        $awal = Carbon::parse($mulai)->startOfDay();
        $akhir = Carbon::parse($selesai)->startOfDay();
        $rentang = [$awal->toDateString(), $akhir->toDateString()];

        $query = Reservasi::query()->whereBetween('tanggal_main', $rentang);

        $total = (clone $query)->count();

        $perStatusRaw = (clone $query)
            ->selectRaw('status_reservasi, COUNT(*) as jumlah')
            ->groupBy('status_reservasi')
            ->pluck('jumlah', 'status_reservasi');

        $perStatus = [];
        foreach (Reservasi::DAFTAR_STATUS as $kode => $label) {
            $perStatus[] = [
                'kode' => $kode,
                'label' => $label,
                'jumlah' => (int) ($perStatusRaw[$kode] ?? 0),
            ];
        }

        $perLapanganRaw = (clone $query)
            ->selectRaw("id_lapangan, COUNT(*) as jumlah, SUM(CASE WHEN status_reservasi IN ('dikonfirmasi', 'selesai') THEN 1 ELSE 0 END) as terpakai")
            ->groupBy('id_lapangan')
            ->get()
            ->keyBy('id_lapangan');

        $perLapangan = Lapangan::orderBy('nama_lapangan')
            ->get()
            ->map(function (Lapangan $lapangan) use ($perLapanganRaw) {
                $baris = $perLapanganRaw->get($lapangan->id_lapangan);

                return [
                    'id_lapangan' => $lapangan->id_lapangan,
                    'nama_lapangan' => $lapangan->nama_lapangan,
                    'status_lapangan' => $lapangan->status,
                    'jumlah' => (int) ($baris->jumlah ?? 0),
                    'terpakai' => (int) ($baris->terpakai ?? 0),
                ];
            })
            ->values()
            ->all();

        $perHariRaw = (clone $query)
            ->selectRaw('tanggal_main, COUNT(*) as jumlah')
            ->groupBy('tanggal_main')
            ->get()
            ->mapWithKeys(fn ($baris) => [Carbon::parse($baris->tanggal_main)->toDateString() => (int) $baris->jumlah]);

        $perHari = [];
        for ($kursor = $awal->copy(); $kursor->lte($akhir); $kursor->addDay()) {
            $tanggal = $kursor->toDateString();
            $perHari[] = [
                'tanggal' => $tanggal,
                'label' => Format::tanggal($tanggal),
                'jumlah' => $perHariRaw->get($tanggal, 0),
            ];
        }

        $perBulanRaw = (clone $query)
            ->selectRaw("DATE_FORMAT(tanggal_main, '%Y-%m') as bulan, COUNT(*) as jumlah")
            ->groupByRaw("DATE_FORMAT(tanggal_main, '%Y-%m')")
            ->pluck('jumlah', 'bulan');

        $perBulan = [];
        $kursorBulan = $awal->copy()->startOfMonth();
        $akhirBulan = $akhir->copy()->startOfMonth();

        while ($kursorBulan->lte($akhirBulan)) {
            $bulan = $kursorBulan->format('Y-m');
            $perBulan[] = [
                'bulan' => $bulan,
                'label' => Format::bulanTahun($kursorBulan),
                'jumlah' => (int) ($perBulanRaw[$bulan] ?? 0),
            ];
            $kursorBulan->addMonth();
        }

        $jumlahPerStatus = collect($perStatus)->keyBy('kode');

        return [
            'mulai' => $awal->toDateString(),
            'selesai' => $akhir->toDateString(),
            'total' => $total,
            'terpakai' => (int) $jumlahPerStatus->get('dikonfirmasi')['jumlah'] + (int) $jumlahPerStatus->get('selesai')['jumlah'],
            'menunggu' => (int) $jumlahPerStatus->get('menunggu_pembayaran')['jumlah'] + (int) $jumlahPerStatus->get('menunggu_verifikasi')['jumlah'],
            'dibatalkan' => (int) $jumlahPerStatus->get('dibatalkan')['jumlah'],
            'tidak_hadir' => (int) $jumlahPerStatus->get('tidak_hadir')['jumlah'],
            'per_status' => $perStatus,
            'per_lapangan' => $perLapangan,
            'per_hari' => $perHari,
            'per_bulan' => $perBulan,
        ];
    }

    public function pendapatanPerLapangan(Carbon|string $mulai, Carbon|string $selesai): array
    {
        $awal = Carbon::parse($mulai)->startOfDay();
        $akhir = Carbon::parse($selesai)->startOfDay();

        return DB::table('pembayaran as p')
            ->join('reservasi as r', 'r.id_reservasi', '=', 'p.id_reservasi')
            ->where('p.status_verifikasi', 'disetujui')
            ->whereRaw('COALESCE(p.waktu_verifikasi, p.waktu_bayar) BETWEEN ? AND ?', [
                $awal->toDateTimeString(),
                $akhir->copy()->endOfDay()->toDateTimeString(),
            ])
            ->selectRaw('r.id_lapangan, SUM(p.jumlah) as total')
            ->groupBy('r.id_lapangan')
            ->pluck('total', 'r.id_lapangan')
            ->map(fn ($nilai) => (float) $nilai)
            ->all();
    }

    public function bandingkanPeriode(
        Carbon|string $aMulai,
        Carbon|string $aSelesai,
        Carbon|string $bMulai,
        Carbon|string $bSelesai
    ): array {
        $a = $this->metrikPeriode($aMulai, $aSelesai);
        $b = $this->metrikPeriode($bMulai, $bSelesai);

        $definisiMetrik = [
            'pendapatan' => ['label' => 'Pendapatan', 'format' => 'rupiah'],
            'jumlah_transaksi' => ['label' => 'Transaksi disetujui', 'format' => 'angka'],
            'reservasi_terpakai' => ['label' => 'Reservasi dikonfirmasi & selesai', 'format' => 'angka'],
            'jam_terpakai' => ['label' => 'Jam terpakai', 'format' => 'jam'],
            'okupansi_persen' => ['label' => 'Okupansi', 'format' => 'persen'],
        ];

        $perbandingan = [];
        foreach ($definisiMetrik as $kunci => $meta) {
            $nilaiA = (float) $a[$kunci];
            $nilaiB = (float) $b[$kunci];

            $perbandingan[] = [
                'kunci' => $kunci,
                'label' => $meta['label'],
                'format' => $meta['format'],
                'nilai_a' => $nilaiA,
                'nilai_b' => $nilaiB,
                'perubahan_persen' => $this->hitungPerubahan($nilaiA, $nilaiB),
            ];
        }

        $okupansiA = collect($a['okupansi']['per_lapangan'])->keyBy('id_lapangan');
        $okupansiB = collect($b['okupansi']['per_lapangan'])->keyBy('id_lapangan');
        $pendapatanA = $this->pendapatanPerLapangan($aMulai, $aSelesai);
        $pendapatanB = $this->pendapatanPerLapangan($bMulai, $bSelesai);

        $perLapangan = collect($a['okupansi']['per_lapangan'])
            ->map(function (array $baris) use ($okupansiB, $pendapatanA, $pendapatanB) {
                $id = $baris['id_lapangan'];
                $barisB = $okupansiB->get($id);
                $nilaiA = (float) ($pendapatanA[$id] ?? 0);
                $nilaiB = (float) ($pendapatanB[$id] ?? 0);

                return [
                    'id_lapangan' => $id,
                    'nama_lapangan' => $baris['nama_lapangan'],
                    'pendapatan_a' => $nilaiA,
                    'pendapatan_b' => $nilaiB,
                    'perubahan_pendapatan_persen' => $this->hitungPerubahan($nilaiA, $nilaiB),
                    'jam_terpakai_a' => (float) $baris['jam_terpakai'],
                    'jam_terpakai_b' => (float) ($barisB['jam_terpakai'] ?? 0),
                    'okupansi_a' => (float) $baris['okupansi_persen'],
                    'okupansi_b' => (float) ($barisB['okupansi_persen'] ?? 0),
                ];
            })
            ->values()
            ->all();

        return [
            'periode_a' => [
                'mulai' => $a['mulai'],
                'selesai' => $a['selesai'],
                'pendapatan' => $a['pendapatan'],
                'jumlah_transaksi' => $a['jumlah_transaksi'],
                'reservasi_terpakai' => $a['reservasi_terpakai'],
                'total_reservasi' => $a['total_reservasi'],
                'jam_terpakai' => $a['jam_terpakai'],
                'okupansi_persen' => $a['okupansi_persen'],
            ],
            'periode_b' => [
                'mulai' => $b['mulai'],
                'selesai' => $b['selesai'],
                'pendapatan' => $b['pendapatan'],
                'jumlah_transaksi' => $b['jumlah_transaksi'],
                'reservasi_terpakai' => $b['reservasi_terpakai'],
                'total_reservasi' => $b['total_reservasi'],
                'jam_terpakai' => $b['jam_terpakai'],
                'okupansi_persen' => $b['okupansi_persen'],
            ],
            'perbandingan' => $perbandingan,
            'per_lapangan' => $perLapangan,
        ];
    }

    private function metrikPeriode(Carbon|string $mulai, Carbon|string $selesai): array
    {
        $awal = Carbon::parse($mulai)->startOfDay();
        $akhir = Carbon::parse($selesai)->startOfDay();

        $pendapatan = $this->ringkasanPendapatan($awal, $akhir);
        $reservasi = $this->ringkasanReservasi($awal, $akhir);
        $okupansi = $this->okupansiService->laporan($awal, $akhir);

        return [
            'mulai' => $awal->toDateString(),
            'selesai' => $akhir->toDateString(),
            'pendapatan' => (float) $pendapatan['total'],
            'jumlah_transaksi' => (int) $pendapatan['jumlah_transaksi'],
            'reservasi_terpakai' => (int) $reservasi['terpakai'],
            'total_reservasi' => (int) $reservasi['total'],
            'jam_terpakai' => (float) $okupansi['jam_terpakai'],
            'okupansi_persen' => (float) $okupansi['okupansi_persen'],
            'okupansi' => $okupansi,
        ];
    }

    private function hitungPerubahan(float $nilaiA, float $nilaiB): ?float
    {
        if (abs($nilaiA) < 0.00001) {
            return abs($nilaiB) < 0.00001 ? 0.0 : null;
        }

        return round((($nilaiB - $nilaiA) / $nilaiA) * 100, 1);
    }

    private function queryPembayaranDisetujui(Carbon $awal, Carbon $akhir): Builder
    {
        return Pembayaran::query()
            ->where('status_verifikasi', 'disetujui')
            ->whereRaw('COALESCE(waktu_verifikasi, waktu_bayar) BETWEEN ? AND ?', [
                $awal->copy()->startOfDay()->toDateTimeString(),
                $akhir->copy()->endOfDay()->toDateTimeString(),
            ]);
    }
}
