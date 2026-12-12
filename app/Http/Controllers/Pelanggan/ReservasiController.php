<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelanggan\BuatReservasiPelangganRequest;
use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Pengaturan;
use App\Models\Reservasi;
use App\Services\JadwalService;
use App\Services\ReservasiService;
use App\Services\TarifService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReservasiController extends Controller
{
    public function __construct(
        private readonly JadwalService $jadwalService,
        private readonly TarifService $tarifService,
        private readonly ReservasiService $reservasiService
    ) {}

    public function index(Request $request): View
    {
        $pelanggan = $this->pastikanProfilPelanggan($request);
        $status = $request->query('status', '');

        $daftarReservasi = Reservasi::with(['lapangan'])
            ->where('id_pelanggan', $pelanggan->id_pelanggan)
            ->when(
                array_key_exists($status, Reservasi::DAFTAR_STATUS),
                fn ($q) => $q->where('status_reservasi', $status)
            )
            ->orderByDesc('waktu_dibuat')
            ->orderByDesc('id_reservasi')
            ->paginate(10)
            ->withQueryString();

        return view('pelanggan.reservasi.index', [
            'daftarReservasi' => $daftarReservasi,
            'statusAktif' => $status,
        ]);
    }

    public function ringkasan(Request $request): View|RedirectResponse
    {
        $data = $request->isMethod('post')
            ? $request->validate([
                'id_lapangan' => ['required', 'integer', 'exists:lapangan,id_lapangan'],
                'tanggal_main' => ['required', 'date', 'after_or_equal:today'],
                'jam_mulai' => ['required', 'date_format:H:i'],
                'lama_sewa' => ['required', 'integer', 'min:1', 'max:15'],
            ])
            : $request->session()->get('reservasi_tertunda');

        if (! $data) {
            return redirect()->route('lapangan.index')
                ->with('info', 'Silakan pilih lapangan dan jam bermain terlebih dahulu.');
        }

        $request->session()->put('reservasi_tertunda', $data);
        $lapangan = Lapangan::findOrFail($data['id_lapangan']);

        try {
            $waktu = DB::transaction(fn () => $this->jadwalService->validasiDanCekBentrok(
                $lapangan,
                $data['tanggal_main'],
                $data['jam_mulai'],
                (int) $data['lama_sewa']
            ));
            $hitung = $this->tarifService->hitungRincian($lapangan, $waktu['jam_mulai'], (int) $data['lama_sewa']);
        } catch (DomainException $e) {
            $request->session()->forget('reservasi_tertunda');

            return redirect()->route('lapangan.jadwal', [
                'lapangan' => $lapangan->id_lapangan,
                'tanggal' => $data['tanggal_main'],
            ])->with('galat', $e->getMessage());
        }

        $menitBatas = (int) Pengaturan::ambil('batas_waktu_bayar_menit', 120);

        return view('pelanggan.reservasi.ringkasan', [
            'lapangan' => $lapangan,
            'tanggalMain' => $waktu['tanggal_main'],
            'jamMulai' => substr($waktu['jam_mulai'], 0, 5),
            'jamSelesai' => substr($waktu['jam_selesai'], 0, 5),
            'lamaSewa' => (int) $data['lama_sewa'],
            'hitung' => $hitung,
            'menitBatas' => $menitBatas,
        ]);
    }

    public function store(BuatReservasiPelangganRequest $request): RedirectResponse
    {
        $lapangan = Lapangan::findOrFail($request->integer('id_lapangan'));
        $pelanggan = $this->pastikanProfilPelanggan($request);

        try {
            $reservasi = $this->reservasiService->buatReservasi(
                $lapangan,
                $pelanggan,
                $request->user(),
                $request->input('tanggal_main'),
                $request->input('jam_mulai'),
                $request->integer('lama_sewa'),
                'menunggu_pembayaran',
                'Reservasi dibuat oleh pelanggan'
            );
        } catch (DomainException $e) {
            return redirect()->route('lapangan.jadwal', [
                'lapangan' => $lapangan->id_lapangan,
                'tanggal' => $request->input('tanggal_main'),
            ])->with('galat', $e->getMessage());
        }

        $request->session()->forget('reservasi_tertunda');

        return redirect()->route('pelanggan.reservasi.show', $reservasi)
            ->with('sukses', "Reservasi {$reservasi->kode_reservasi} berhasil dibuat! Silakan lakukan transfer DP sebelum batas waktu berakhir.");
    }

    public function show(Reservasi $reservasi): View
    {
        Gate::authorize('view', $reservasi);

        $reservasi->load(['lapangan', 'pelanggan', 'rincian', 'riwayatTransaksi.pengguna', 'pembayaran']);

        $rekening = [
            'bank' => Pengaturan::ambil('nama_bank', 'BCA'),
            'nomor' => Pengaturan::ambil('nomor_rekening', '1234567890'),
            'atas_nama' => Pengaturan::ambil('atas_nama_rekening', 'Telaga Futsal Yogyakarta'),
        ];

        return view('pelanggan.reservasi.show', [
            'reservasi' => $reservasi,
            'rekening' => $rekening,
        ]);
    }

    private function pastikanProfilPelanggan(Request $request): Pelanggan
    {
        $pengguna = $request->user();

        return Pelanggan::firstOrCreate(
            ['id_pengguna' => $pengguna->id_pengguna],
            [
                'nama_pelanggan' => $pengguna->nama,
                'nomor_telepon' => '-',
                'jumlah_tidak_hadir' => 0,
                'sering_tidak_hadir' => false,
            ]
        );
    }
}
