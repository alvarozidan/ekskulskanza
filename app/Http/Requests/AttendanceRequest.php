<?php

namespace App\Http\Requests;

use App\Enums\StatusKehadiran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; 
    }


    public function rules(): array
    {
        return [
            'absensi' => ['required', 'array', 'min:1', 'max:500'],
            'absensi.*.status' => ['required', Rule::enum(StatusKehadiran::class)],
            'absensi.*.catatan' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'absensi' => 'Absensi',
            'absensi.*.status' => 'Status kehadiran',
            'absensi.*.catatan' => 'Catatan',
        ];
    }

    public function messages(): array
    {
        return ['absensi.required' => 'Tidak ada data absensi yang dikirim.'];
    }
}
