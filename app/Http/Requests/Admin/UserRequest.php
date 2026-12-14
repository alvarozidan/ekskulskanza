<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Enums\StatusAkun;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Akses dijaga middleware role:admin pada route.
    }

    protected function prepareForValidation(): void
    {
        $input = ['username' => Str::lower(trim((string) $this->input('username')))];

        // Admin yang mengedit dirinya sendiri: role & status DIPAKSA tetap,
        // apa pun yang dikirim browser (field di form hanya di-disable).
        $target = $this->route('user');
        if ($target && $target->is($this->user())) {
            $input['role'] = $target->role->value;
            $input['status_akun'] = $target->status_akun->value;
        }

        $this->merge($input);
    }

    public function rules(): array
    {
        $target = $this->route('user'); // null saat tambah baru
        $isCreate = $target === null;

        return [
            'nama' => ['required', 'string', 'max:255'],
            'username' => [
                'required', 'string', 'min:4', 'max:50',
                'regex:/^[a-z0-9._]+$/',
                Rule::unique('users', 'username')->ignore($target?->getKey()),
            ],
            'role' => ['required', Rule::enum(Role::class)],
            'status_akun' => ['required', Rule::enum(StatusAkun::class)],
            'extracurricular_id' => [
                Rule::requiredIf(fn () => $this->input('role') === Role::Pengurus->value),
                'nullable', 'integer', 'exists:extracurriculars,id',
            ],
            'password' => [$isCreate ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Username hanya boleh berisi huruf kecil, angka, titik, dan garis bawah.',
            'extracurricular_id.required' => 'Pengurus wajib ditugaskan ke satu ekstrakurikuler.',
        ];
    }

    public function attributes(): array
    {
        return ['extracurricular_id' => 'Ekstrakurikuler'];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $target = $this->route('user');

                if ($target
                    && $this->input('role') !== Role::Pembina->value
                    && $target->ekskulDibina()->exists()) {
                    $validator->errors()->add(
                        'role',
                        'Pembina ini masih membina ekstrakurikuler. Ganti pembina pada ekskul terkait terlebih dahulu.'
                    );
                }
            },
        ];
    }
}
