<?php

namespace App\Services;

use App\Models\JamOperasional;
use App\Models\Lapangan;
use App\Models\Reservasi;
use App\Models\SlotTerblokir;
use App\Models\Tarif;
use App\Support\Format;
use DomainException;
use Illuminate\Support\Carbon;

class JadwalService
{
    /**
     * Bangun daftar slot per jam untuk satu lapangan pada tanggal tertentu.
     *
     * @return array{
     *     operasional: JamOperasional|null,
     *     slots: array<int, array{
     *         jam_mulai: string,
     *         jam_selesai: string,
     *         label_jam: string,
     *         status: string,
     *         bisa_dipilih: bool,
     *         kategori_jam: string|null,
     *         tarif_per_jam: float|null,
     *         keterangan: string|null
     *     }>
     * }
     */
    public function generateSlotHarian(Lapangan $lapangan, string $tanggal): array
    {
        if ($lapangan->status !== 'aktif') {
            return ['operasional' => null, 'slots' => []];
        }

        $tanggalCarbon = Carbon::parse($tanggal)->startOfDay();
        $hari = Format::hariDariTanggal($tanggalCarbon);

        $operasional = JamOperasional::where('id_lapangan', $lapangan->id_lapangan)
            ->where('hari', $hari)
            ->first();

        if (! $operasional) {
            return ['operasional' => null, 'slots' => []];
        }

        $reservasiAktif = Reservasi::where('id_lapangan', $lapangan->id_lapangan)
            ->whereDate('tanggal_main', $tanggalCarbon->toDateString())
            ->statusAktif()
            ->get(['jam_mulai', 'jam_selesai', 'status_reservasi']);

        $blokirList = SlotTerblokir::where('id_lapangan', $lapangan->id_lapangan)
            ->whereDate('tanggal', $tanggalCarbon->toDateString())
            ->get(['jam_mulai', 'jam_selesai', 'alasan']);

        $tarifList = Tarif::where('id_lapangan', $lapangan->id_lapangan)
            ->orderBy('jam_mulai')
            ->get();

        $buka = Carbon::createFromFormat('H:i', substr($operasional->jam_buka, 0, 5));
        $tutup = Carbon::createFromFormat('H:i', substr($operasional->jam_tutup, 0, 5));
        $sekarang = now();
        $hariIni = $tanggalCarbon->isSameDay($sekarang);
        $masaLalu = $tanggalCarbon->lt($sekarang->copy()->startOfDay());

        $slots = [];
        $cursor = $buka->copy();

        while ($cursor->copy()->addHour()->lte($tutup)) {
            $slotAwal = $cursor->copy();
            $slotAkhir = $cursor->copy()->addHour();
            $awalStr = $slotAwal->format('H:i:s');
            $akhirStr = $slotAkhir->format('H:i:s');

            $tarifCocok = $tarifList->first(
                fn (Tarif $t) => $t->jam_mulai <= $awalStr && $t->jam_selesai >= $akhirStr
            );

            $blokirCocok = $blokirList->first(
                fn (SlotTerblokir $b) => $b->jam_mulai < $akhirStr && $b->jam_selesai > $awalStr
            );

            $reservasiCocok = $reservasiAktif->first(
                fn (Reservasi $r) => $r->jam_mulai < $akhirStr && $r->jam_selesai > $awalStr
            );

            $sudahLewat = $masaLalu || ($hariIni && $slotAwal->format('H:i:s') <= $sekarang->format('H:i:s'));

            if ($blokirCocok) {
                $status = 'diblokir';
                $bisaDipilih = false;
                $keterangan = 'Diblokir: ' . $blokirCocok->alasan;
            } elseif ($reservasiCocok) {
                $status = 'terisi';
                $bisaDipilih = false;
                $keterangan = 'Sudah dipesan';
            } elseif ($sudahLewat) {
                $status = 'tutup';
                $bisaDipilih = false;
                $keterangan = 'Waktu sudah lewat';
            } elseif (! $tarifCocok) {
                $status = 'tutup';
                $bisaDipilih = false;
                $keterangan = 'Tarif belum diatur';
            } else {
                $status = 'tersedia';
                $bisaDipilih = true;
                $keterangan = null;
            }

            $slots[] = [
                'jam_mulai' => $slotAwal->format('H:i'),
                'jam_selesai' => $slotAkhir->format('H:i'),
                'label_jam' => $slotAwal->format('H:i') . ' – ' . $slotAkhir->format('H:i'),
                'status' => $status,
                'bisa_dipilih' => $bisaDipilih,
                'kategori_jam' => $tarifCocok?->kategori_jam,
                'tarif_per_jam' => $tarifCocok ? (float) $tarifCocok->tarif_per_jam : null,
                'keterangan' => $keterangan,
            ];

            $cursor->addHour();
        }

        return [
            'operasional' => $operasional,
            'slots' => $slots,
        ];
    }

    /**
     * Validasi aturan jadwal dan periksa bentrok dalam transaksi (dengan row lock).
     *
     * @return array{jam_mulai: string, jam_selesai: string, tanggal_main: string}
     */
    public function validasiDanCekBentrok(
        Lapangan $lapangan,
        string $tanggalMain,
        string $jamMulai,
        int $lamaSewa,
        ?int $kecualiIdReservasi = null,
        bool $ketatWaktuSekarang = true
    ): array {
        // Kunci baris lapangan agar dua transaksi bersamaan pada lapangan sama saling menunggu.
        $lapanganTerkunci = Lapangan::where('id_lapangan', $lapangan->id_lapangan)
            ->lockForUpdate()
            ->first();

        if (! $lapanganTerkunci || $lapanganTerkunci->status !== 'aktif') {
            throw new DomainException('Lapangan sedang nonaktif dan tidak dapat dipesan.');
        }

        if ($lamaSewa <= 0 || $lamaSewa > 15) {
            throw new DomainException('Lama sewa harus antara 1 sampai 15 jam.');
        }

        $tanggalCarbon = Carbon::parse($tanggalMain)->startOfDay();
        $tanggalStr = $tanggalCarbon->toDateString();

        if ($tanggalCarbon->lt(now()->startOfDay())) {
            throw new DomainException('Tanggal main tidak boleh di masa lalu.');
        }

        $jamMulaiCarbon = Carbon::createFromFormat('H:i', substr($jamMulai, 0, 5));
        $jamSelesaiCarbon = $jamMulaiCarbon->copy()->addHours($lamaSewa);

        // Cegah melewati tengah malam (jam_selesai harus pada hari yang sama atau tepat 24:00? Skema TIME maks 23:59:59)
        if ($jamSelesaiCarbon->format('Y-m-d') !== $jamMulaiCarbon->format('Y-m-d')) {
            throw new DomainException('Rentang jam sewa melebihi batas hari yang sama.');
        }

        $jamMulaiStr = $jamMulaiCarbon->format('H:i:s');
        $jamSelesaiStr = $jamSelesaiCarbon->format('H:i:s');

        if ($ketatWaktuSekarang) {
            $waktuMulaiPenuh = Carbon::parse($tanggalStr . ' ' . $jamMulaiStr);
            if ($waktuMulaiPenuh->lte(now())) {
                throw new DomainException('Jam mulai yang dipilih sudah terlewat.');
            }
        }

        $hari = Format::hariDariTanggal($tanggalCarbon);
        $operasional = JamOperasional::where('id_lapangan', $lapangan->id_lapangan)
            ->where('hari', $hari)
            ->first();

        if (! $operasional) {
            throw new DomainException('Lapangan tidak beroperasi pada hari ' . (Format::HARI_LABEL[$hari] ?? $hari) . '.');
        }

        if ($jamMulaiStr < $operasional->jam_buka || $jamSelesaiStr > $operasional->jam_tutup) {
            throw new DomainException(
                sprintf(
                    'Jam sewa harus berada dalam jam operasional (%s – %s).',
                    Format::jam($operasional->jam_buka),
                    Format::jam($operasional->jam_tutup)
                )
            );
        }

        // Cek bentrok dengan slot terblokir
        $blokir = SlotTerblokir::where('id_lapangan', $lapangan->id_lapangan)
            ->whereDate('tanggal', $tanggalStr)
            ->where('jam_mulai', '<', $jamSelesaiStr)
            ->where('jam_selesai', '>', $jamMulaiStr)
            ->lockForUpdate()
            ->first();

        if ($blokir) {
            throw new DomainException('Slot waktu tersebut sedang ditutup/diblokir: ' . $blokir->alasan);
        }

        // Cek bentrok dengan reservasi berstatus aktif
        $bentrokReservasi = Reservasi::where('id_lapangan', $lapangan->id_lapangan)
            ->whereDate('tanggal_main', $tanggalStr)
            ->statusAktif()
            ->when($kecualiIdReservasi, fn ($q) => $q->where('id_reservasi', '!=', $kecualiIdReservasi))
            ->where('jam_mulai', '<', $jamSelesaiStr)
            ->where('jam_selesai', '>', $jamMulaiStr)
            ->lockForUpdate()
            ->first();

        if ($bentrokReservasi) {
            throw new DomainException('Slot waktu yang dipilih sudah terisi oleh reservasi lain.');
        }

        return [
            'tanggal_main' => $tanggalStr,
            'jam_mulai' => $jamMulaiStr,
            'jam_selesai' => $jamSelesaiStr,
        ];
    }

    /**
     * Periksa apakah rentang waktu yang akan diblokir bentrok dengan reservasi aktif.
     */
    public function cekBentrokUntukBlokir(int $idLapangan, string $tanggal, string $jamMulai, string $jamSelesai): ?Reservasi
    {
        return Reservasi::with('pelanggan')
            ->where('id_lapangan', $idLapangan)
            ->whereDate('tanggal_main', $tanggal)
            ->statusAktif()
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->first();
    }
}
