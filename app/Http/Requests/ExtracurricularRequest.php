<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\Extracurricular;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ExtracurricularRequest extends FormRequest
{
    public function authorize(): bool
    {
        $target = $this->route('extracurricular'); // null saat tambah baru

        return $target
            ? Gate::allows('update', $target)
            : Gate::allows('create', Extracurricular::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_ekskul' => Str::upper(trim((string) $this->input('kode_ekskul'))),
        ]);
    }

    public function rules(): array
    {
        $target = $this->route('extracurricular');
        $pembinaSaatIni = $target?->pembina_id;

        return [
            'kode_ekskul' => [
                'required', 'string', 'max:20',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('extracurriculars', 'kode_ekskul')->ignore($target?->getKey()),
            ],
            'nama_ekskul' => [
                'required', 'string', 'max:255', 'not_regex:/[,;]/',
                Rule::unique('extracurriculars', 'nama_ekskul')->ignore($target?->getKey()),
            ],
            'pembina_id' => [
                'required', 'integer',
                // Harus user ber-role pembina yang aktif (atau pembina yang sedang menjabat).
                Rule::exists('users', 'id')->where(function ($query) use ($pembinaSaatIni) {
                    $query->where('role', Role::Pembina->value)
                        ->where(function ($w) use ($pembinaSaatIni) {
                            $w->where('status_akun', StatusAkun::Aktif->value);
                            if ($pembinaSaatIni) {
                                $w->orWhere('id', $pembinaSaatIni);
                            }
                        });
                }),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_ekskul.regex' => 'Kode hanya boleh huruf besar, angka, tanda hubung, dan garis bawah (tanpa spasi).',
            'pembina_id.exists' => 'Pembina yang dipilih tidak valid atau akunnya nonaktif.',
        ];
    }
}
