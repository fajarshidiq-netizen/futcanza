<?php

namespace App\Http\Controllers\Pemilik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pemilik\FilterLaporanRequest;
use App\Services\OkupansiService;
use Illuminate\View\View;

class OkupansiController extends Controller
{
    public function __construct(
        private readonly OkupansiService $okupansiService
    ) {}

    public function index(FilterLaporanRequest $request): View
    {
        $periode = $request->periode();
        $laporan = $this->okupansiService->laporan($periode['mulai'], $periode['selesai']);

        return view('pemilik.laporan.okupansi', compact('laporan', 'periode'));
    }
}
