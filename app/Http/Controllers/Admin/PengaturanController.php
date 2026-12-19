<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SimpanPengaturanRequest;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public const DEFAULT_PENGATURAN = [
        'persentase_dp' => 30,
        'batas_ajukan_perubahan_jam' => 24,
        'ambang_sering_tidak_hadir' => 3,
    ];

    public function edit(): View
    {
        $pengaturan = [];

        foreach (self::DEFAULT_PENGATURAN as $kunci => $default) {
            $pengaturan[$kunci] = Pengaturan::ambil($kunci, $default);
        }

        return view('admin.pengaturan.edit', compact('pengaturan'));
    }

    public function update(SimpanPengaturanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            foreach ($data as $kunci => $nilai) {
                Pengaturan::simpan($kunci, $nilai);
            }
        });

        return back()->with('sukses', 'Pengaturan berhasil disimpan. Nilai baru berlaku untuk reservasi berikutnya.');
    }
}
