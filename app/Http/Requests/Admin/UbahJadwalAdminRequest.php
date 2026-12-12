<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UbahJadwalAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'id_lapangan' => ['required', 'integer', 'exists:lapangan,id_lapangan'],
            'tanggal_main' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'lama_sewa' => ['required', 'integer', 'min:1', 'max:15'],
            'alasan' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_lapangan.required' => 'Lapangan wajib dipilih.',
            'tanggal_main.required' => 'Tanggal baru wajib diisi.',
            'tanggal_main.after_or_equal' => 'Tanggal baru tidak boleh di masa lalu.',
            'jam_mulai.required' => 'Jam mulai baru wajib diisi.',
            'lama_sewa.required' => 'Lama sewa wajib diisi.',
            'alasan.required' => 'Alasan perubahan jadwal wajib diisi.',
        ];
    }
}
