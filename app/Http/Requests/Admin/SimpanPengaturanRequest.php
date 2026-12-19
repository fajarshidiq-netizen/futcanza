<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SimpanPengaturanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'persentase_dp' => ['required', 'integer', 'min:0', 'max:100'],
            'batas_ajukan_perubahan_jam' => ['required', 'integer', 'min:0', 'max:168'],
            'ambang_sering_tidak_hadir' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }

    public function messages(): array
    {
        return [
            'persentase_dp.required' => 'Persentase DP wajib diisi.',
            'persentase_dp.integer' => 'Persentase DP harus berupa angka bulat.',
            'persentase_dp.min' => 'Persentase DP minimal 0%.',
            'persentase_dp.max' => 'Persentase DP maksimal 100%.',
            'batas_ajukan_perubahan_jam.required' => 'Batas pengajuan perubahan wajib diisi.',
            'batas_ajukan_perubahan_jam.integer' => 'Batas pengajuan perubahan harus berupa angka jam.',
            'batas_ajukan_perubahan_jam.min' => 'Batas pengajuan perubahan minimal 0 jam.',
            'batas_ajukan_perubahan_jam.max' => 'Batas pengajuan perubahan maksimal 168 jam (7 hari).',
            'ambang_sering_tidak_hadir.required' => 'Ambang sering tidak hadir wajib diisi.',
            'ambang_sering_tidak_hadir.min' => 'Ambang sering tidak hadir minimal 1 kali.',
        ];
    }
}
