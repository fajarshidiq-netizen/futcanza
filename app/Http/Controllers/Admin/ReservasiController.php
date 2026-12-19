<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BuatReservasiAdminRequest;
use App\Http\Requests\Admin\UbahJadwalAdminRequest;
use App\Models\Lapangan;
use App\Models\Pelanggan;
use App\Models\Reservasi;
use App\Services\ReservasiService;
use App\Services\PembayaranService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReservasiController extends Controller
{
    public function __construct(
        private readonly ReservasiService $reservasiService,
        private readonly PembayaranService $pembayaranService
    ) {}

    public function index(Request $request): View
    {
        $tanggal = $request->query('tanggal', '');
        $idLapangan = $request->query('id_lapangan', '');
        $status = $request->query('status_reservasi', '');
        $cari = trim((string) $request->query('cari', ''));

        $daftarReservasi = Reservasi::with(['lapangan', 'pelanggan'])
            ->when($tanggal !== '', fn ($q) => $q->whereDate('tanggal_main', $tanggal))
            ->when($idLapangan !== '', fn ($q) => $q->where('id_lapangan', $idLapangan))
            ->when(
                array_key_exists($status, Reservasi::DAFTAR_STATUS),
                fn ($q) => $q->where('status_reservasi', $status)
            )
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($sub) use ($cari) {
                    $sub->where('kode_reservasi', 'like', "%{$cari}%")
                        ->orWhereHas('pelanggan', function ($p) use ($cari) {
                            $p->where('nama_pelanggan', 'like', "%{$cari}%")
                                ->orWhere('nomor_telepon', 'like', "%{$cari}%");
                        });
                });
            })
            ->orderByDesc('tanggal_main')
            ->orderBy('jam_mulai')
            ->paginate(15)
            ->withQueryString();

        $daftarLapangan = Lapangan::orderBy('nama_lapangan')->get();

        return view('admin.reservasi.index', compact(
            'daftarReservasi',
            'daftarLapangan',
            'tanggal',
            'idLapangan',
            'status',
            'cari'
        ));
    }

    public function create(): View
    {
        $daftarLapangan = Lapangan::aktif()->orderBy('nama_lapangan')->get();
        $daftarPelanggan = Pelanggan::orderBy('nama_pelanggan')->get();

        return view('admin.reservasi.create', compact('daftarLapangan', 'daftarPelanggan'));
    }

    public function store(BuatReservasiAdminRequest $request): RedirectResponse
    {
        $lapangan = Lapangan::findOrFail($request->integer('id_lapangan'));

        if ($request->input('tipe_pelanggan') === 'terdaftar') {
            $pelanggan = Pelanggan::findOrFail($request->integer('id_pelanggan'));
        } else {
            $pelanggan = Pelanggan::create([
                'id_pengguna' => null,
                'nama_pelanggan' => $request->string('nama_pelanggan')->trim()->toString(),
                'nomor_telepon' => $request->string('nomor_telepon')->trim()->toString(),
                'jumlah_tidak_hadir' => 0,
                'sering_tidak_hadir' => false,
                'catatan' => 'Pelanggan walk-in/telepon dicatat admin',
            ]);
        }

        $statusAwal = $request->input('status_awal', 'menunggu_pembayaran');
        $opsiPembayaran = $request->input('opsi_pembayaran', 'dp');

        try {
            $reservasi = DB::transaction(function () use ($lapangan, $pelanggan, $request, $statusAwal, $opsiPembayaran) {
                $reservasi = $this->reservasiService->buatReservasi(
                    $lapangan,
                    $pelanggan,
                    $request->user(),
                    $request->input('tanggal_main'),
                    $request->input('jam_mulai'),
                    $request->integer('lama_sewa'),
                    'menunggu_pembayaran',
                    'Reservasi manual dibuat oleh admin',
                    false,
                    $opsiPembayaran
                );

                // Reservasi manual yang langsung dikonfirmasi selalu disertai
                // pembayaran tunai yang dicatat admin.
                if ($statusAwal === 'dikonfirmasi') {
                    $jumlah = $opsiPembayaran === 'lunas'
                        ? (float) $reservasi->total_biaya
                        : (float) $reservasi->nominal_dp;

                    $this->pembayaranService->catatManual(
                        $reservasi,
                        $request->user(),
                        $opsiPembayaran,
                        'tunai',
                        $jumlah,
                        'Pembayaran tunai saat reservasi manual dibuat'
                    );
                }

                return $reservasi;
            });
        } catch (DomainException $e) {
            return back()->withInput()->with('galat', $e->getMessage());
        }

        $pesan = $statusAwal === 'dikonfirmasi'
            ? "Reservasi manual {$reservasi->kode_reservasi} dibuat dan pembayaran tunai dicatat."
            : "Reservasi manual {$reservasi->kode_reservasi} berhasil dibuat.";

        return redirect()->route('admin.reservasi.show', $reservasi)
            ->with('sukses', $pesan);
    }

    public function show(Reservasi $reservasi): View
    {
        $reservasi->load([
            'lapangan',
            'pelanggan',
            'pembuat',
            'rincian',
            'pembayaran.pemverifikasi',
            'pengajuanPerubahan.pemroses',
            'riwayatTransaksi.pengguna',
        ]);
        $daftarLapangan = Lapangan::aktif()->orderBy('nama_lapangan')->get();

        return view('admin.reservasi.show', [
            'reservasi' => $reservasi,
            'daftarLapangan' => $daftarLapangan,
            'totalDibayar' => $reservasi->totalPembayaranDisetujui(),
            'sisaTagihan' => $reservasi->sisaTagihan(),
        ]);
    }

    public function tandai(Request $request, Reservasi $reservasi): RedirectResponse
    {
        $validated = $request->validate([
            'status_baru' => ['required', Rule::in(['dikonfirmasi', 'selesai', 'tidak_hadir', 'dibatalkan'])],
            'alasan' => ['required_if:status_baru,dibatalkan', 'nullable', 'string', 'max:255'],
        ], [
            'status_baru.required' => 'Status baru wajib dipilih.',
            'alasan.required_if' => 'Alasan pembatalan wajib diisi.',
        ]);

        $statusSekarang = $reservasi->status_reservasi;
        $statusBaru = $validated['status_baru'];

        if (in_array($statusSekarang, ['dibatalkan', 'selesai', 'tidak_hadir'], true)) {
            return back()->with('galat', 'Reservasi yang sudah selesai, dibatalkan, atau tidak hadir tidak dapat diubah statusnya.');
        }

        if (in_array($statusBaru, ['selesai', 'tidak_hadir'], true) && $statusSekarang !== 'dikonfirmasi') {
            return back()->with('galat', 'Hanya reservasi berstatus Dikonfirmasi yang dapat ditandai Selesai atau Tidak Hadir.');
        }

        $keterangan = match ($statusBaru) {
            'dikonfirmasi' => 'Dikonfirmasi oleh admin',
            'selesai' => 'Ditandai selesai oleh admin',
            'tidak_hadir' => 'Pelanggan ditandai tidak hadir oleh admin',
            'dibatalkan' => 'Dibatalkan oleh admin. Alasan: ' . $validated['alasan'],
        };

        $this->reservasiService->ubahStatus($reservasi, $statusBaru, $request->user(), $keterangan);

        return back()->with('sukses', 'Status reservasi berhasil diperbarui menjadi ' . (Reservasi::DAFTAR_STATUS[$statusBaru] ?? $statusBaru) . '.');
    }

    public function ubahJadwal(UbahJadwalAdminRequest $request, Reservasi $reservasi): RedirectResponse
    {
        if (! in_array($reservasi->status_reservasi, Reservasi::STATUS_AKTIF, true)) {
            return back()->with('galat', 'Jadwal tidak dapat diubah karena reservasi sudah tidak aktif.');
        }

        $lapanganBaru = Lapangan::findOrFail($request->integer('id_lapangan'));

        try {
            $this->reservasiService->ubahJadwal(
                $reservasi,
                $lapanganBaru,
                $request->input('tanggal_main'),
                $request->input('jam_mulai'),
                $request->integer('lama_sewa'),
                $request->user(),
                $request->string('alasan')->trim()->toString()
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('galat', $e->getMessage());
        }

        return back()->with('sukses', 'Jadwal reservasi berhasil diperbarui dan dicatat pada riwayat.');
    }
}
