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
}
