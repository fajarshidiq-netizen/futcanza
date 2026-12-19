<?php

namespace App\Http\Requests\Pelanggan;

use App\Models\Reservasi;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AjukanPerubahanRequest extends FormRequest
{
    public function authorize(): bool
    {
        $reservasi = $this->route('reservasi');

        return $this->user()?->adalahPelanggan()
            && $reservasi instanceof Reservasi
            && Gate::forUser($this->user())->allows('view', $reservasi);
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(['pembatalan', 'perubahan_jadwal'])],
            'alasan' => ['required', 'string', 'min:5', 'max:1000'],
            'tanggal_baru' => ['required_if:jenis,perubahan_jadwal', 'nullable', 'date', 'after_or_equal:today'],
            'jam_mulai_baru' => ['required_if:jenis,perubahan_jadwal', 'nullable', 'date_format:H:i'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.required' => 'Jenis pengajuan wajib dipilih.',
            'jenis.in' => 'Jenis pengajuan tidak valid.',
            'alasan.required' => 'Alasan pengajuan wajib diisi.',
            'alasan.min' => 'Alasan pengajuan minimal 5 karakter.',
            'alasan.max' => 'Alasan pengajuan maksimal 1000 karakter.',
            'tanggal_baru.required_if' => 'Tanggal baru wajib diisi untuk perubahan jadwal.',
            'tanggal_baru.date' => 'Tanggal baru tidak valid.',
            'tanggal_baru.after_or_equal' => 'Tanggal baru tidak boleh di masa lalu.',
            'jam_mulai_baru.required_if' => 'Jam mulai baru wajib diisi untuk perubahan jadwal.',
            'jam_mulai_baru.date_format' => 'Format jam mulai baru harus JJ:MM.',
        ];
    }
}
