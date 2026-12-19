<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BuatReservasiAdminRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'tipe_pelanggan' => ['required', Rule::in(['terdaftar', 'baru'])],
            'id_pelanggan' => ['required_if:tipe_pelanggan,terdaftar', 'nullable', 'integer', 'exists:pelanggan,id_pelanggan'],
            'nama_pelanggan' => ['required_if:tipe_pelanggan,baru', 'nullable', 'string', 'max:100'],
            'nomor_telepon' => ['required_if:tipe_pelanggan,baru', 'nullable', 'string', 'min:8', 'max:20'],
            'id_lapangan' => ['required', 'integer', 'exists:lapangan,id_lapangan'],
            'tanggal_main' => ['required', 'date', 'after_or_equal:today'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'lama_sewa' => ['required', 'integer', 'min:1', 'max:15'],
            'status_awal' => ['nullable', Rule::in(['menunggu_pembayaran', 'dikonfirmasi'])],
            'opsi_pembayaran' => ['nullable', Rule::in(['dp', 'lunas'])],
        ];
    }

    public function messages(): array
    {
        return [
            'id_pelanggan.required_if' => 'Silakan pilih pelanggan terdaftar.',
            'nama_pelanggan.required_if' => 'Nama pelanggan baru wajib diisi.',
            'nomor_telepon.required_if' => 'Nomor telepon pelanggan baru wajib diisi.',
            'id_lapangan.required' => 'Lapangan wajib dipilih.',
            'tanggal_main.required' => 'Tanggal main wajib diisi.',
            'tanggal_main.after_or_equal' => 'Tanggal main tidak boleh di masa lalu.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'lama_sewa.required' => 'Lama sewa wajib diisi.',
            'opsi_pembayaran.in' => 'Opsi pembayaran harus DP atau Lunas.',
        ];
    }
}
