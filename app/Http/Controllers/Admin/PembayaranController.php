<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CatatPembayaranRequest;
use App\Models\Reservasi;
use App\Services\PembayaranService;
use DomainException;
use Illuminate\Http\RedirectResponse;

class PembayaranController extends Controller
{
    public function __construct(
        private readonly PembayaranService $pembayaranService
    ) {}

    /**
     * Catat pembayaran tunai langsung oleh admin (DP, lunas, atau pelunasan).
     */
    public function catat(CatatPembayaranRequest $request, Reservasi $reservasi): RedirectResponse
    {
        try {
            $this->pembayaranService->catatManual(
                $reservasi,
                $request->user(),
                $request->input('jenis'),
                $request->input('metode'),
                (float) $request->input('jumlah'),
                $request->input('catatan')
            );
        } catch (DomainException $e) {
            return back()->withInput()->with('galat', $e->getMessage());
        }

        return back()->with('sukses', 'Pembayaran tunai berhasil dicatat.');
    }
}
