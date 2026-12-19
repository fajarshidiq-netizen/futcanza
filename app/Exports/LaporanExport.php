<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanExport implements FromArray, ShouldAutoSize, WithCustomCsvSettings, WithStyles, WithTitle
{
    private array $baris = [];

    /** @var int[] */
    private array $barisJudul = [];

    /** @var int[] */
    private array $barisHeader = [];

    public function __construct(private readonly array $payload)
    {
        $this->siapkanBaris();
    }

    public function array(): array
    {
        return $this->baris;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $gaya = [];

        foreach ($this->barisJudul as $nomorBaris) {
            $gaya[$nomorBaris] = [
                'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '0B241E']],
            ];
        }

        foreach ($this->barisHeader as $nomorBaris) {
            $gaya[$nomorBaris] = [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '0E7A5F'],
                ],
            ];
        }

        return $gaya;
    }

    public function title(): string
    {
        return mb_substr((string) ($this->payload['judul'] ?? 'Laporan'), 0, 31);
    }

    public function getCsvSettings(): array
    {
        return [
            'delimiter' => ',',
            'use_bom' => true,
        ];
    }

    private function siapkanBaris(): void
    {
        $this->baris[] = [$this->payload['judul'] ?? 'Laporan'];
        $this->barisJudul[] = count($this->baris);

        $this->baris[] = ['Periode', $this->payload['periode'] ?? '-'];
        $this->baris[] = ['Dibuat', $this->payload['dibuat'] ?? '-'];
        $this->baris[] = [];

        foreach ($this->payload['seksi'] ?? [] as $seksi) {
            $this->baris[] = [$seksi['judul']];
            $this->barisJudul[] = count($this->baris);

            $this->baris[] = array_values($seksi['kolom']);
            $this->barisHeader[] = count($this->baris);

            foreach ($seksi['baris'] as $baris) {
                $this->baris[] = array_values($baris);
            }

            $this->baris[] = [];
        }
    }
}
