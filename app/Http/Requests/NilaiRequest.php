<?php

namespace App\Http\Requests;

use App\Enums\Predikat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NilaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga policy lewat ->can('kelolaNilai') di route.
    }

    public function rules(): array
    {
        return [
            'periode_id' => ['required', 'integer', 'exists:academic_years,id'],
            'nilai' => ['required', 'array', 'min:1', 'max:500'],
            // Kosong = belum dinilai (NULL). Selain A-D ditolak.
            'nilai.*.predikat' => ['nullable', Rule::enum(Predikat::class)],
        ];
    }

    public function attributes(): array
    {
        return [
            'nilai' => 'Data nilai',
            'nilai.*.predikat' => 'Predikat',
        ];
    }

    public function messages(): array
    {
        return [
            'nilai.required' => 'Tidak ada data nilai yang dikirim.',
        ];
    }
}
