<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JamOperasional;
use App\Models\Lapangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class JamOperasionalController extends Controller
{
    public function edit(Lapangan $lapangan): View
    {
        $jamPerHari = $lapangan->jamOperasional()->get()->keyBy('hari');

        return view('admin.lapangan.jam-operasional', [
            'lapangan' => $lapangan,
            'daftarHari' => JamOperasional::DAFTAR_HARI,
            'jamPerHari' => $jamPerHari,
        ]);
    }

    public function update(Request $request, Lapangan $lapangan): RedirectResponse
    {
        $daftarHari = array_keys(JamOperasional::DAFTAR_HARI);
        $rules = [];

        foreach ($daftarHari as $hari) {
            $rules["jadwal.{$hari}.buka"] = ['nullable', 'boolean'];
            $rules["jadwal.{$hari}.jam_buka"] = ["required_if:jadwal.{$hari}.buka,1", 'nullable', 'date_format:H:i'];
            $rules["jadwal.{$hari}.jam_tutup"] = [
                "required_if:jadwal.{$hari}.buka,1",
                'nullable',
                'date_format:H:i',
                "after:jadwal.{$hari}.jam_buka",
            ];
        }

        $messages = [];
        foreach (JamOperasional::DAFTAR_HARI as $hari => $label) {
            $messages["jadwal.{$hari}.jam_buka.required_if"] = "Jam buka hari {$label} wajib diisi.";
            $messages["jadwal.{$hari}.jam_tutup.required_if"] = "Jam tutup hari {$label} wajib diisi.";
            $messages["jadwal.{$hari}.jam_tutup.after"] = "Jam tutup hari {$label} harus lebih akhir daripada jam buka.";
        }

        $validated = $request->validate($rules, $messages);
        $jadwalInput = $validated['jadwal'] ?? [];

        DB::transaction(function () use ($lapangan, $daftarHari, $jadwalInput) {
            foreach ($daftarHari as $hari) {
                $row = $jadwalInput[$hari] ?? [];
                $buka = ! empty($row['buka']);

                if ($buka) {
                    JamOperasional::updateOrCreate(
                        [
                            'id_lapangan' => $lapangan->id_lapangan,
                            'hari' => $hari,
                        ],
                        [
                            'jam_buka' => $row['jam_buka'] . ':00',
                            'jam_tutup' => $row['jam_tutup'] . ':00',
                        ]
                    );
                } else {
                    JamOperasional::where('id_lapangan', $lapangan->id_lapangan)
                        ->where('hari', $hari)
                        ->delete();
                }
            }
        });

        return redirect()->route('admin.lapangan.index')
            ->with('sukses', "Jam operasional {$lapangan->nama_lapangan} berhasil diperbarui.");
    }
}
