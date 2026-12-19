<?php

namespace App\Http\Requests\Pemilik;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FilterLaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $alias = [
            'mulai' => ['mulai', 'tanggal_mulai', 'start_date', 'dari'],
            'selesai' => ['selesai', 'tanggal_selesai', 'end_date', 'sampai', 'hingga'],
            'a_mulai' => ['a_mulai', 'periode_a_mulai', 'mulai_a'],
            'a_selesai' => ['a_selesai', 'periode_a_selesai', 'selesai_a'],
            'b_mulai' => ['b_mulai', 'periode_b_mulai', 'mulai_b'],
            'b_selesai' => ['b_selesai', 'periode_b_selesai', 'selesai_b'],
        ];

        $gabungan = [];

        foreach ($alias as $utama => $daftarNama) {
            if ($this->filled($utama)) {
                $gabungan[$utama] = $this->input($utama);

                continue;
            }

            foreach ($daftarNama as $nama) {
                if ($this->filled($nama)) {
                    $gabungan[$utama] = $this->input($nama);
                    break;
                }
            }
        }

        $this->merge($gabungan);
    }

    public function rules(): array
    {
        return [
            'laporan' => ['nullable', Rule::in(['pendapatan', 'reservasi', 'okupansi', 'perbandingan'])],
            'mulai' => ['nullable', 'date_format:Y-m-d'],
            'selesai' => ['nullable', 'date_format:Y-m-d'],
            'a_mulai' => ['nullable', 'date_format:Y-m-d'],
            'a_selesai' => ['nullable', 'date_format:Y-m-d'],
            'b_mulai' => ['nullable', 'date_format:Y-m-d'],
            'b_selesai' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $modePerbandingan = $this->laporan() === 'perbandingan'
                || $this->filled('a_mulai')
                || $this->filled('a_selesai')
                || $this->filled('b_mulai')
                || $this->filled('b_selesai');

            if ($modePerbandingan) {
                $periode = $this->periodePerbandingan();

                if ($periode['a_mulai'] > $periode['a_selesai']) {
                    $validator->errors()->add('a_selesai', 'Tanggal selesai periode A tidak boleh lebih awal dari tanggal mulai.');
                }

                if ($periode['b_mulai'] > $periode['b_selesai']) {
                    $validator->errors()->add('b_selesai', 'Tanggal selesai periode B tidak boleh lebih awal dari tanggal mulai.');
                }
            }

            if (! $modePerbandingan || $this->filled('mulai') || $this->filled('selesai')) {
                $periode = $this->periode();

                if ($periode['mulai'] > $periode['selesai']) {
                    $validator->errors()->add('selesai', 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
                }
            }
        });
    }

    public function laporan(): string
    {
        return (string) ($this->input('laporan') ?: 'pendapatan');
    }

    /**
     * @return array{mulai: string, selesai: string}
     */
    public function periode(): array
    {
        return [
            'mulai' => (string) ($this->input('mulai') ?: now()->startOfMonth()->toDateString()),
            'selesai' => (string) ($this->input('selesai') ?: now()->toDateString()),
        ];
    }

    /**
     * @return array{a_mulai: string, a_selesai: string, b_mulai: string, b_selesai: string}
     */
    public function periodePerbandingan(): array
    {
        $bulanLalu = now()->subMonthNoOverflow();

        return [
            'a_mulai' => (string) ($this->input('a_mulai') ?: $bulanLalu->copy()->startOfMonth()->toDateString()),
            'a_selesai' => (string) ($this->input('a_selesai') ?: $bulanLalu->copy()->endOfMonth()->toDateString()),
            'b_mulai' => (string) ($this->input('b_mulai') ?: now()->startOfMonth()->toDateString()),
            'b_selesai' => (string) ($this->input('b_selesai') ?: now()->toDateString()),
        ];
    }

    public function messages(): array
    {
        return [
            'laporan.in' => 'Jenis laporan tidak dikenal.',
            'mulai.date_format' => 'Tanggal mulai harus memakai format YYYY-MM-DD.',
            'selesai.date_format' => 'Tanggal selesai harus memakai format YYYY-MM-DD.',
            'a_mulai.date_format' => 'Tanggal mulai periode A harus memakai format YYYY-MM-DD.',
            'a_selesai.date_format' => 'Tanggal selesai periode A harus memakai format YYYY-MM-DD.',
            'b_mulai.date_format' => 'Tanggal mulai periode B harus memakai format YYYY-MM-DD.',
            'b_selesai.date_format' => 'Tanggal selesai periode B harus memakai format YYYY-MM-DD.',
        ];
    }

    public function attributes(): array
    {
        return [
            'mulai' => 'tanggal mulai',
            'selesai' => 'tanggal selesai',
            'a_mulai' => 'tanggal mulai periode A',
            'a_selesai' => 'tanggal selesai periode A',
            'b_mulai' => 'tanggal mulai periode B',
            'b_selesai' => 'tanggal selesai periode B',
        ];
    }
}
