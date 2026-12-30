<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Services\JadwalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function __construct(
        private readonly JadwalService $jadwalService
    ) {}

    public function index(Request $request): View
    {
        $tanggal = $this->normalisasiTanggal($request->query('tanggal'));
        $nama = trim((string) $request->query('nama', ''));
        $kategoriJam = $request->query('kategori_jam', '');

        $query = Lapangan::aktif()
            ->with(['tarif' => fn ($q) => $q->orderBy('jam_mulai'), 'jamOperasional'])
            ->orderBy('nama_lapangan');

        if ($nama !== '') {
            $query->where(function ($q) use ($nama) {
                $q->where('nama_lapangan', 'like', "%{$nama}%")
                    ->orWhere('deskripsi', 'like', "%{$nama}%");
            });
        }

        if (in_array($kategoriJam, ['biasa', 'sibuk'], true)) {
            $query->whereHas('tarif', fn ($q) => $q->where('kategori_jam', $kategoriJam));
        }

        $daftarLapangan = $query->get()->map(function (Lapangan $lapangan) use ($tanggal, $kategoriJam) {
            $jadwal = $this->jadwalService->generateSlotHarian($lapangan, $tanggal);
            $slotTersedia = collect($jadwal['slots'])
                ->where('status', 'tersedia')
                ->when(
                    in_array($kategoriJam, ['biasa', 'sibuk'], true),
                    fn ($col) => $col->where('kategori_jam', $kategoriJam)
                );

            $lapangan->setAttribute('jumlah_slot_tersedia', $slotTersedia->count());
            $lapangan->setAttribute('jam_operasional_hari', $jadwal['operasional']);

            return $lapangan;
        });

        return view('publik.lapangan.index', [
            'daftarLapangan' => $daftarLapangan,
            'tanggal' => $tanggal,
            'nama' => $nama,
            'kategoriJam' => $kategoriJam,
        ]);
    }

    public function jadwal(Request $request, Lapangan $lapangan): View
    {
        if ($lapangan->status !== 'aktif') {
            abort(404, 'Lapangan tidak tersedia.');
        }

        $tanggal = $this->normalisasiTanggal($request->query('tanggal'));
        $jadwal = $this->jadwalService->generateSlotHarian($lapangan, $tanggal);

        $lapangan->load(['tarif' => fn ($q) => $q->orderBy('jam_mulai')]);

        return view('publik.lapangan.jadwal', [
            'lapangan' => $lapangan,
            'tanggal' => $tanggal,
            'operasional' => $jadwal['operasional'],
            'slots' => $jadwal['slots'],
            'serverNowMs' => now()->getTimestampMs(),
        ]);
    }

    /**
     * Simpan pilihan jadwal sementara agar tamu yang belum login diarahkan ke /masuk
     * dan otomatis kembali ke ringkasan reservasi setelah login/daftar.
     */
    public function siapkanPemesanan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_lapangan' => ['required', 'integer', 'exists:lapangan,id_lapangan'],
            'tanggal_main' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'lama_sewa' => ['required', 'integer', 'min:1', 'max:15'],
        ]);

        $waktuMulai = Carbon::parse($data['tanggal_main'] . ' ' . $data['jam_mulai']);
        if ($waktuMulai->lte(now())) {
            return back()->withInput()->with('galat', 'Jam mulai yang dipilih sudah terlewat. Silakan pilih jam lain.');
        }

        $request->session()->put('reservasi_tertunda', $data);

        $pengguna = $request->user();
        if (! $pengguna) {
            return redirect()->route('masuk')
                ->with('info', 'Silakan masuk atau daftar akun pelanggan terlebih dahulu untuk melanjutkan pemesanan.');
        }

        if (! $pengguna->adalahPelanggan()) {
            $request->session()->forget('reservasi_tertunda');
            return back()->with('galat', 'Hanya akun pelanggan yang dapat melakukan pemesanan dari halaman ini. Gunakan menu Kelola Reservasi pada panel admin.');
        }

        return redirect()->route('pelanggan.reservasi.ringkasan');
    }

    private function normalisasiTanggal(?string $input): string
    {
        if (! $input) {
            return now()->toDateString();
        }

        try {
            $parsed = Carbon::parse($input);
            return $parsed->lt(now()->startOfDay()) ? now()->toDateString() : $parsed->toDateString();
        } catch (\Throwable) {
            return now()->toDateString();
        }
    }
}
