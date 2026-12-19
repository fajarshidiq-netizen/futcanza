<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CatatPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(['dp', 'lunas', 'pelunasan'])],
            'metode' => ['required', Rule::in(['tunai'])],
            'jumlah' => ['required', 'numeric', 'min:1', 'max:999999999999'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.required' => 'Jenis pembayaran wajib dipilih.',
            'jenis.in' => 'Jenis pembayaran tidak valid.',
            'metode.required' => 'Metode pembayaran wajib dipilih.',
            'metode.in' => 'Pembayaran manual admin hanya mendukung tunai.',
            'jumlah.required' => 'Jumlah pembayaran wajib diisi.',
            'jumlah.numeric' => 'Jumlah pembayaran harus berupa angka.',
            'jumlah.min' => 'Jumlah pembayaran harus lebih dari nol.',
            'catatan.max' => 'Catatan maksimal 255 karakter.',
        ];
    }
}
