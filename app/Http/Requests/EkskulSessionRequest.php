<?php

namespace App\Http\Requests;

use App\Models\AcademicYear;
use App\Models\EkskulSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EkskulSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga policy lewat ->can() di route.
    }

    public function rules(): array
    {
        /** @var EkskulSession|null $sesi */
        $sesi = $this->route('ekskulSession'); // null saat tambah baru

        // Ekskul dan periode TIDAK berasal dari form.
        $ekskulId = $sesi?->extracurricular_id ?? $this->route('extracurricular')->id;
        $periodeId = $sesi?->academic_year_id ?? AcademicYear::active()->value('id');

        return [
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'sesi_ke' => [
                'required', 'integer', 'min:1', 'max:20',
                Rule::unique('ekskul_sessions', 'sesi_ke')
                    ->where('academic_year_id', $periodeId)
                    ->where('extracurricular_id', $ekskulId)
                    ->where('tanggal', $this->input('tanggal'))
                    ->ignore($sesi?->getKey()),
            ],
            'materi_kegiatan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.date_format' => 'Format tanggal tidak valid.',
            'sesi_ke.unique' => 'Pertemuan pada tanggal dan sesi ini sudah ada.',
        ];
    }
}
