<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanLapanganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->adalahAdmin() ?? false;
    }

    public function rules(): array
    {
        $lapangan = $this->route('lapangan');
        $idLapangan = $lapangan?->id_lapangan;

        return [
            'nama_lapangan' => [
                'required',
                'string',
                'max:100',
                Rule::unique('lapangan', 'nama_lapangan')->ignore($idLapangan, 'id_lapangan'),
            ],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'status' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_lapangan.required' => 'Nama lapangan wajib diisi.',
            'nama_lapangan.unique' => 'Nama lapangan tersebut sudah digunakan.',
            'foto.image' => 'Berkas foto harus berupa gambar.',
            'foto.mimes' => 'Format foto harus JPG atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'status.required' => 'Status lapangan wajib dipilih.',
        ];
    }
}
