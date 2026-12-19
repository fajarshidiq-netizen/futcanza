<?php

namespace App\Http\Controllers\Pemilik;

use App\Exports\LaporanExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\FilterLaporanRequest;
use App\Services\LaporanService;
use App\Services\OkupansiService;
use App\Support\Format;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class LaporanController extends Controller
{
    public function __construct(
        private readonly LaporanService $laporanService,
        private readonly OkupansiService $okupansiService
    ) {}

    public function pendapatan(FilterLaporanRequest $request): View
    {
        $periode = $request->periode();

        $laporan = $this->laporanService->ringkasanPendapatan($periode['mulai'], $periode['selesai']);
        $hariIni = $this->laporanService->ringkasanPendapatan(now()->toDateString(), now()->toDateString());
        $bulanIni = $this->laporanService->ringkasanPendapatan(
            now()->startOfMonth()->toDateString(),
            now()->toDateString()
        );

        return view('pemilik.laporan.pendapatan', compact('laporan', 'periode', 'hariIni', 'bulanIni'));
    }

    public function reservasi(FilterLaporanRequest $request): View
    {
        $periode = $request->periode();
        $laporan = $this->laporanService->ringkasanReservasi($periode['mulai'], $periode['selesai']);

        return view('pemilik.laporan.reservasi', compact('laporan', 'periode'));
    }

    public function perbandingan(FilterLaporanRequest $request): View
    {
        $periode = $request->periodePerbandingan();

        $laporan = $this->laporanService->bandingkanPeriode(
            $periode['a_mulai'],
            $periode['a_selesai'],
            $periode['b_mulai'],
            $periode['b_selesai']
        );

        return view('pemilik.laporan.perbandingan', compact('laporan', 'periode'));
    }

    public function ekspor(FilterLaporanRequest $request, string $format): Response
    {
        $jenis = $request->laporan();
        $payload = $this->payloadEkspor($request, $jenis);

        if ($jenis === 'perbandingan') {
            $periode = $request->periodePerbandingan();
            $suffix = $periode['a_mulai'] . '_' . $periode['b_selesai'];
        } else {
            $periode = $request->periode();
            $suffix = $periode['mulai'] . '_' . $periode['selesai'];
        }

        $namaFile = "laporan-{$jenis}-{$suffix}";

        if ($format === 'pdf') {
            return Pdf::loadView('pemilik.laporan.pdf', ['payload' => $payload])
                ->setPaper('a4', 'portrait')
                ->download($namaFile . '.pdf');
        }

        $writerType = $format === 'xlsx' ? ExcelWriter::XLSX : ExcelWriter::CSV;

        return Excel::download(new LaporanExport($payload), $namaFile . '.' . $format, $writerType);
    }

    private function payloadEkspor(FilterLaporanRequest $request, string $jenis): array
    {
        return match ($jenis) {
            'reservasi' => $this->payloadReservasi($request),
            'okupansi' => $this->payloadOkupansi($request),
            'perbandingan' => $this->payloadPerbandingan($request),
            default => $this->payloadPendapatan($request),
        };
    }

    private function payloadPendapatan(FilterLaporanRequest $request): array
    {
        $periode = $request->periode();
        $data = $this->laporanService->ringkasanPendapatan($periode['mulai'], $periode['selesai']);

        return [
            'judul' => 'Laporan Pendapatan',
            'periode' => $this->labelPeriode($periode['mulai'], $periode['selesai']),
            'dibuat' => Format::tanggalWaktu(now()),
            'seksi' => [
                [
                    'judul' => 'Ringkasan',
                    'kolom' => ['Indikator', 'Nilai'],
                    'baris' => [
                        ['Total pendapatan', Format::rupiah($data['total'])],
                        ['Jumlah transaksi disetujui', Format::angka($data['jumlah_transaksi'])],
                        ['Rata-rata per transaksi', Format::rupiah($data['rata_rata'])],
                        ['Pembayaran QRIS', Format::rupiah($data['per_metode']['qris'] ?? 0)],
                        ['Pembayaran tunai', Format::rupiah($data['per_metode']['tunai'] ?? 0)],
                        ['Pembayaran transfer', Format::rupiah($data['per_metode']['transfer'] ?? 0)],
                    ],
                ],
                [
                    'judul' => 'Pendapatan harian',
                    'kolom' => ['Tanggal', 'Jumlah transaksi', 'Pendapatan'],
                    'baris' => array_map(fn ($baris) => [
                        Format::tanggal($baris['tanggal']),
                        Format::angka($baris['jumlah_transaksi']),
                        Format::rupiah($baris['total']),
                    ], $data['harian']),
                ],
                [
                    'judul' => 'Pendapatan bulanan',
                    'kolom' => ['Bulan', 'Jumlah transaksi', 'Pendapatan'],
                    'baris' => array_map(fn ($baris) => [
                        $baris['label'],
                        Format::angka($baris['jumlah_transaksi']),
                        Format::rupiah($baris['total']),
                    ], $data['bulanan']),
                ],
            ],
        ];
    }

    private function payloadReservasi(FilterLaporanRequest $request): array
    {
        $periode = $request->periode();
        $data = $this->laporanService->ringkasanReservasi($periode['mulai'], $periode['selesai']);

        return [
            'judul' => 'Laporan Reservasi',
            'periode' => $this->labelPeriode($periode['mulai'], $periode['selesai']),
            'dibuat' => Format::tanggalWaktu(now()),
            'seksi' => [
                [
                    'judul' => 'Ringkasan',
                    'kolom' => ['Indikator', 'Nilai'],
                    'baris' => [
                        ['Total reservasi', Format::angka($data['total'])],
                        ['Dikonfirmasi & selesai', Format::angka($data['terpakai'])],
                        ['Menunggu pembayaran / verifikasi', Format::angka($data['menunggu'])],
                        ['Dibatalkan', Format::angka($data['dibatalkan'])],
                        ['Tidak hadir', Format::angka($data['tidak_hadir'])],
                    ],
                ],
                [
                    'judul' => 'Reservasi per status',
                    'kolom' => ['Status', 'Jumlah'],
                    'baris' => array_map(fn ($baris) => [
                        $baris['label'],
                        Format::angka($baris['jumlah']),
                    ], $data['per_status']),
                ],
                [
                    'judul' => 'Reservasi per lapangan',
                    'kolom' => ['Lapangan', 'Total reservasi', 'Dikonfirmasi & selesai'],
                    'baris' => array_map(fn ($baris) => [
                        $baris['nama_lapangan'],
                        Format::angka($baris['jumlah']),
                        Format::angka($baris['terpakai']),
                    ], $data['per_lapangan']),
                ],
                [
                    'judul' => 'Reservasi harian',
                    'kolom' => ['Tanggal', 'Jumlah reservasi'],
                    'baris' => array_map(fn ($baris) => [
                        Format::tanggal($baris['tanggal']),
                        Format::angka($baris['jumlah']),
                    ], $data['per_hari']),
                ],
                [
                    'judul' => 'Reservasi bulanan',
                    'kolom' => ['Bulan', 'Jumlah reservasi'],
                    'baris' => array_map(fn ($baris) => [
                        $baris['label'],
                        Format::angka($baris['jumlah']),
                    ], $data['per_bulan']),
                ],
            ],
        ];
    }

    private function payloadOkupansi(FilterLaporanRequest $request): array
    {
        $periode = $request->periode();
        $data = $this->okupansiService->laporan($periode['mulai'], $periode['selesai']);

        return [
            'judul' => 'Laporan Okupansi',
            'periode' => $this->labelPeriode($periode['mulai'], $periode['selesai']),
            'dibuat' => Format::tanggalWaktu(now()),
            'seksi' => [
                [
                    'judul' => 'Ringkasan',
                    'kolom' => ['Indikator', 'Nilai'],
                    'baris' => [
                        ['Jam terpakai', Format::angka($data['jam_terpakai'], 1) . ' jam'],
                        ['Jam tersedia', Format::angka($data['jam_tersedia'], 1) . ' jam'],
                        ['Tingkat okupansi', Format::persen($data['okupansi_persen'])],
                        ['Jam paling ramai', $this->labelJamPuncak($data['jam_paling_ramai'])],
                        ['Jam paling sepi', $this->labelJamPuncak($data['jam_paling_sepi'])],
                    ],
                ],
                [
                    'judul' => 'Okupansi per lapangan',
                    'kolom' => ['Lapangan', 'Jam terpakai', 'Jam tersedia', 'Okupansi'],
                    'baris' => array_map(fn ($baris) => [
                        $baris['nama_lapangan'],
                        Format::angka($baris['jam_terpakai'], 1) . ' jam',
                        Format::angka($baris['jam_tersedia'], 1) . ' jam',
                        Format::persen($baris['okupansi_persen']),
                    ], $data['per_lapangan']),
                ],
                [
                    'judul' => 'Trafik per jam',
                    'kolom' => ['Jam', 'Jumlah sesi'],
                    'baris' => array_map(fn ($baris) => [
                        $baris['jam'],
                        Format::angka($baris['jumlah']),
                    ], $data['trafik_jam']),
                ],
                [
                    'judul' => 'Tren harian',
                    'kolom' => ['Tanggal', 'Jam terpakai', 'Jam tersedia', 'Okupansi'],
                    'baris' => array_map(fn ($baris) => [
                        Format::tanggal($baris['tanggal']),
                        Format::angka($baris['jam_terpakai'], 1) . ' jam',
                        Format::angka($baris['jam_tersedia'], 1) . ' jam',
                        Format::persen($baris['okupansi_persen']),
                    ], $data['tren_harian']),
                ],
            ],
        ];
    }

    private function payloadPerbandingan(FilterLaporanRequest $request): array
    {
        $periode = $request->periodePerbandingan();
        $data = $this->laporanService->bandingkanPeriode(
            $periode['a_mulai'],
            $periode['a_selesai'],
            $periode['b_mulai'],
            $periode['b_selesai']
        );

        $barisMetrik = array_map(function (array $baris) {
            return [
                $baris['label'],
                $this->formatNilaiMetrik((float) $baris['nilai_a'], $baris['format']),
                $this->formatNilaiMetrik((float) $baris['nilai_b'], $baris['format']),
                Format::perubahanPersen($baris['perubahan_persen']),
            ];
        }, $data['perbandingan']);

        return [
            'judul' => 'Laporan Perbandingan Periode',
            'periode' => sprintf(
                'Periode A: %s | Periode B: %s',
                $this->labelPeriode($periode['a_mulai'], $periode['a_selesai']),
                $this->labelPeriode($periode['b_mulai'], $periode['b_selesai'])
            ),
            'dibuat' => Format::tanggalWaktu(now()),
            'seksi' => [
                [
                    'judul' => 'Ringkasan perbandingan',
                    'kolom' => ['Indikator', 'Periode A', 'Periode B', 'Perubahan'],
                    'baris' => $barisMetrik,
                ],
                [
                    'judul' => 'Perbandingan per lapangan',
                    'kolom' => ['Lapangan', 'Pendapatan A', 'Pendapatan B', 'Okupansi A', 'Okupansi B'],
                    'baris' => array_map(fn ($baris) => [
                        $baris['nama_lapangan'],
                        Format::rupiah($baris['pendapatan_a']),
                        Format::rupiah($baris['pendapatan_b']),
                        Format::persen($baris['okupansi_a']),
                        Format::persen($baris['okupansi_b']),
                    ], $data['per_lapangan']),
                ],
            ],
        ];
    }

    private function labelPeriode(string $mulai, string $selesai): string
    {
        return Format::tanggal($mulai) . ' s.d. ' . Format::tanggal($selesai);
    }

    private function labelJamPuncak(?array $data): string
    {
        if (! $data) {
            return '-';
        }

        return sprintf('%s (%s sesi)', $data['jam'], Format::angka($data['jumlah']));
    }

    private function formatNilaiMetrik(float $nilai, string $format): string
    {
        return match ($format) {
            'rupiah' => Format::rupiah($nilai),
            'persen' => Format::persen($nilai),
            'jam' => Format::angka($nilai, 1) . ' jam',
            default => Format::angka($nilai),
        };
    }
}
