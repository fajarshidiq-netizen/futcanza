<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SimpanTarifRequest;
use App\Models\Lapangan;
use App\Models\Tarif;
use App\Services\TarifService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TarifController extends Controller
{
    public function __construct(
        private readonly TarifService $tarifService
    ) {}

    public function index(Lapangan $lapangan): View
    {
        $daftarTarif = $lapangan->tarif()->orderBy('jam_mulai')->get();

        return view('admin.tarif.index', compact('lapangan', 'daftarTarif'));
    }

    public function store(SimpanTarifRequest $request, Lapangan $lapangan): RedirectResponse
    {
        $data = $this->siapkanData($request);

        try {
            DB::transaction(function () use ($lapangan, $data) {
                if ($this->tarifService->adaTumpangTindih(
                    $lapangan->id_lapangan,
                    $data['jam_mulai'],
                    $data['jam_selesai']
                )) {
                    throw new DomainException('Rentang jam tarif bertumpang tindih dengan tarif lain pada lapangan ini.');
                }

                Tarif::create(['id_lapangan' => $lapangan->id_lapangan] + $data);
            });
        } catch (DomainException $e) {
            return back()->withInput()->with('galat', $e->getMessage());
        }

        return back()->with('sukses', 'Tarif berhasil ditambahkan. Reservasi lama tetap memakai tarif saat pemesanan.');
    }

    public function update(SimpanTarifRequest $request, Tarif $tarif): RedirectResponse
    {
        $data = $this->siapkanData($request);

        try {
            DB::transaction(function () use ($tarif, $data) {
                if ($this->tarifService->adaTumpangTindih(
                    $tarif->id_lapangan,
                    $data['jam_mulai'],
                    $data['jam_selesai'],
                    $tarif->id_tarif
                )) {
                    throw new DomainException('Rentang jam tarif bertumpang tindih dengan tarif lain pada lapangan ini.');
                }

                $tarif->update($data);
            });
        } catch (DomainException $e) {
            return back()->withInput()->with('galat', $e->getMessage());
        }

        return back()->with('sukses', 'Tarif berhasil diperbarui. Reservasi lama tidak terpengaruh karena tarif disalin saat pemesanan.');
    }

    public function destroy(Tarif $tarif): RedirectResponse
    {
        $lapangan = $tarif->lapangan;
        $tarif->delete();

        return redirect()->route('admin.tarif.index', $lapangan)
            ->with('sukses', 'Tarif berhasil dihapus. Reservasi lama tetap aman karena tarif sudah disalin.');
    }

    /**
     * @return array{kategori_jam: string, jam_mulai: string, jam_selesai: string, tarif_per_jam: float}
     */
    private function siapkanData(SimpanTarifRequest $request): array
    {
        return [
            'kategori_jam' => $request->input('kategori_jam'),
            'jam_mulai' => substr($request->input('jam_mulai'), 0, 5) . ':00',
            'jam_selesai' => substr($request->input('jam_selesai'), 0, 5) . ':00',
            'tarif_per_jam' => (float) $request->input('tarif_per_jam'),
        ];
    }
}
