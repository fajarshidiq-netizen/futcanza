<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class Format
{
    public const HARI_ISO_MAP = [
        1 => 'senin',
        2 => 'selasa',
        3 => 'rabu',
        4 => 'kamis',
        5 => 'jumat',
        6 => 'sabtu',
        7 => 'minggu',
    ];

    public const HARI_LABEL = [
        'senin' => 'Senin',
        'selasa' => 'Selasa',
        'rabu' => 'Rabu',
        'kamis' => 'Kamis',
        'jumat' => 'Jumat',
        'sabtu' => 'Sabtu',
        'minggu' => 'Minggu',
    ];

    public static function rupiah(float|int|string $nominal): string
    {
        return 'Rp ' . number_format((float) $nominal, 0, ',', '.');
    }

    public static function tanggal(CarbonInterface|string|null $tanggal): string
    {
        if (! $tanggal) {
            return '-';
        }

        $carbon = $tanggal instanceof CarbonInterface ? $tanggal : Carbon::parse($tanggal);

        return $carbon->format('d-m-Y');
    }

    public static function tanggalHari(CarbonInterface|string|null $tanggal): string
    {
        if (! $tanggal) {
            return '-';
        }

        $carbon = $tanggal instanceof CarbonInterface ? $tanggal : Carbon::parse($tanggal);
        $hari = self::HARI_LABEL[self::hariDariTanggal($carbon)] ?? '';

        return trim($hari . ', ' . $carbon->format('d-m-Y'));
    }

    public static function tanggalWaktu(CarbonInterface|string|null $waktu): string
    {
        if (! $waktu) {
            return '-';
        }

        $carbon = $waktu instanceof CarbonInterface ? $waktu : Carbon::parse($waktu);

        return $carbon->format('d-m-Y H:i');
    }

    public static function jam(string|null $jam): string
    {
        if (! $jam) {
            return '-';
        }

        return substr($jam, 0, 5);
    }

    public static function hariDariTanggal(CarbonInterface|string $tanggal): string
    {
        $carbon = $tanggal instanceof CarbonInterface ? $tanggal : Carbon::parse($tanggal);

        return self::HARI_ISO_MAP[$carbon->dayOfWeekIso] ?? 'senin';
    }

    public const NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public static function bulanTahun(CarbonInterface|string|null $tanggal): string
    {
        if (! $tanggal) {
            return '-';
        }

        $carbon = $tanggal instanceof CarbonInterface ? $tanggal : Carbon::parse($tanggal);

        return (self::NAMA_BULAN[(int) $carbon->format('n')] ?? $carbon->format('F')) . ' ' . $carbon->format('Y');
    }

    public static function angka(float|int|string $nilai, int $desimal = 0): string
    {
        return number_format((float) $nilai, $desimal, ',', '.');
    }

    public static function persen(float|int|string $nilai, int $desimal = 1): string
    {
        return number_format((float) $nilai, $desimal, ',', '.') . '%';
    }

    public static function perubahanPersen(?float $nilai): string
    {
        if ($nilai === null) {
            return '-';
        }

        $tanda = $nilai > 0 ? '+' : '';

        return $tanda . number_format($nilai, 1, ',', '.') . '%';
    }
}
