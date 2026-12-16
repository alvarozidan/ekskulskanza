<?php

namespace App\Http\Requests\Admin;

use App\Enums\JenisKelamin;
use App\Enums\StatusSiswa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga middleware role:admin pada route.
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'nisn' => trim((string) $this->input('nisn')),
            'nama_siswa' => trim((string) $this->input('nama_siswa')),
            'kelas' => Str::upper(trim((string) $this->input('kelas'))),
        ]);
    }

    public function rules(): array
    {
        $target = $this->route('student'); // null saat tambah baru

        return [
            'nisn' => [
                'required',
                'string',
                'regex:/^\d{10}$/',
                Rule::unique('students', 'nisn')->ignore($target?->getKey()),
            ],
            'nama_siswa' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', Rule::enum(JenisKelamin::class)],
            'status_aktif' => ['required', Rule::enum(StatusSiswa::class)],
            'kelas' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'nisn.regex' => 'NISN harus berupa 10 digit angka.',
            'nisn.unique' => 'NISN ini sudah terdaftar.',
        ];
    }
}
