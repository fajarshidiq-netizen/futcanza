<?php

namespace App\Http\Requests\Pelanggan;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BuatReservasiPelangganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahPelanggan() ?? false;
    }

    public function rules(): array
    {
        return [
            'id_lapangan' => ['required', 'integer', 'exists:lapangan,id_lapangan'],
            'tanggal_main' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'lama_sewa' => ['required', 'integer', 'min:1', 'max:15'],
            'opsi_pembayaran' => ['nullable', Rule::in(['dp', 'lunas'])],
        ];
    }

    public function messages(): array
    {
        return [
            'id_lapangan.required' => 'Lapangan wajib dipilih.',
            'id_lapangan.exists' => 'Lapangan yang dipilih tidak ditemukan.',
            'tanggal_main.required' => 'Tanggal main wajib dipilih.',
            'tanggal_main.after_or_equal' => 'Tanggal main tidak boleh di masa lalu.',
            'jam_mulai.required' => 'Jam mulai wajib dipilih.',
            'jam_mulai.date_format' => 'Format jam mulai harus JJ:MM.',
            'lama_sewa.required' => 'Lama sewa wajib diisi.',
            'lama_sewa.min' => 'Lama sewa minimal 1 jam.',
            'lama_sewa.max' => 'Lama sewa maksimal 15 jam.',
            'opsi_pembayaran.in' => 'Opsi pembayaran harus DP atau Lunas.',
        ];
    }
}
