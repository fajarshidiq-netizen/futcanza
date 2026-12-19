<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PembayaranController extends Controller
{
    public function __construct(
        private readonly PembayaranService $pembayaranService,
        private readonly MidtransService $midtransService
    ) {}

    /**
     * Mulai atau lanjutkan pembayaran QRIS untuk reservasi milik pelanggan.
     */
    public function mulai(Request $request, Reservasi $reservasi): RedirectResponse
    {
        Gate::authorize('view', $reservasi);

        try {
            $pembayaran = $this->pembayaranService->mulaiQris(
                $reservasi,
                $request->user(),
                $request->input('opsi_pembayaran', $reservasi->opsi_pembayaran)
            );
        } catch (DomainException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return redirect()->route('pelanggan.pembayaran.qris', $pembayaran);
    }

    /**
     * Arahkan ke Midtrans Snap, atau tampilkan halaman QRIS simulasi lokal.
     */
    public function halaman(Pembayaran $pembayaran): View|RedirectResponse
    {
        $reservasi = $pembayaran->reservasi;
        abort_unless($reservasi !== null, 404);
        Gate::authorize('view', $reservasi);

        if ($pembayaran->status_verifikasi !== 'menunggu' || $reservasi->status_reservasi !== 'menunggu_pembayaran') {
            return redirect()->route('pelanggan.reservasi.show', $reservasi)
                ->with('info', 'Pembayaran ini tidak lagi menunggu.');
        }

        if ($this->midtransService->aktif()) {
            try {
                $url = $this->midtransService->buatTransaksi($pembayaran);
            } catch (DomainException $e) {
                return redirect()->route('pelanggan.reservasi.show', $reservasi)
                    ->with('galat', $e->getMessage());
            }

            return redirect()->away($url);
        }

        $pembayaran->load('reservasi.lapangan');

        return view('pelanggan.pembayaran.qris', [
            'reservasi' => $reservasi,
            'pembayaran' => $pembayaran,
            'simulasi' => $this->midtransService->modeSimulasi(),
        ]);
    }

    /**
     * Tombol simulasi pembayaran berhasil (hanya tersedia tanpa kredensial Midtrans).
     */
    public function simulasiSelesai(Pembayaran $pembayaran): RedirectResponse
    {
        $reservasi = $pembayaran->reservasi;
        abort_unless($reservasi !== null, 404);
        Gate::authorize('view', $reservasi);

        if (! $this->midtransService->modeSimulasi()) {
            abort(403, 'Simulasi pembayaran hanya tersedia dalam mode simulasi.');
        }

        try {
            $this->pembayaranService->tandaiLunasQris($pembayaran, 'simulasi QRIS');
        } catch (DomainException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return redirect()->route('pelanggan.reservasi.show', $reservasi)
            ->with('sukses', $pembayaran->jenis === 'lunas'
                ? 'Pembayaran lunas berhasil. Reservasi langsung dikonfirmasi.'
                : 'Pembayaran DP berhasil. Reservasi dikonfirmasi, sisa tagihan dilunasi di lokasi.');
    }
}
