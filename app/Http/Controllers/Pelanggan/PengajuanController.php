<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pelanggan\AjukanPerubahanRequest;
use App\Models\Reservasi;
use App\Services\PengajuanService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class PengajuanController extends Controller
{
    public function __construct(
        private readonly PengajuanService $pengajuanService
    ) {}

    public function store(AjukanPerubahanRequest $request, Reservasi $reservasi): RedirectResponse
    {
        Gate::authorize('view', $reservasi);

        try {
            $this->pengajuanService->ajukan($reservasi, $request->user(), $request->validated());
        } catch (DomainException $e) {
            return back()->withInput()->with('galat', $e->getMessage());
        }

        return back()->with('sukses', 'Pengajuan berhasil dikirim. Admin akan memproses pengajuan Anda.');
    }
}
