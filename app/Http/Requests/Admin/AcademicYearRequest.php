<?php

namespace App\Http\Requests\Admin;

use App\Enums\Semester;
use App\Models\AcademicYear;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AcademicYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga middleware role:admin pada route.
    }

    public function rules(): array
    {
        return [
            'tahun_ajaran' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'semester' => ['required', Rule::enum(Semester::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'tahun_ajaran.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ];
    }

    /** Validasi lanjutan: dua tahun harus berurutan dan kombinasi tidak boleh kembar. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                [$awal, $akhir] = explode('/', $this->input('tahun_ajaran'));

                if ((int) $akhir !== (int) $awal + 1) {
                    $validator->errors()->add(
                        'tahun_ajaran',
                        'Tahun akhir harus satu tahun setelah tahun awal (contoh: 2026/2027).'
                    );

                    return;
                }

                $sedangDiedit = $this->route('academic_year'); // null saat tambah baru

                $sudahAda = AcademicYear::query()
                    ->where('tahun_ajaran', $this->input('tahun_ajaran'))
                    ->where('semester', $this->input('semester'))
                    ->when($sedangDiedit, fn ($q) => $q->whereKeyNot($sedangDiedit->getKey()))
                    ->exists();

                if ($sudahAda) {
                    $validator->errors()->add('tahun_ajaran', 'Periode tahun ajaran dan semester ini sudah terdaftar.');
                }
            },
        ];
    }
}
