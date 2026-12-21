<?php

namespace App\Models;

use App\Enums\Predikat;
use App\Enums\StatusKeanggotaan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExtracurricularMembership extends Model
{
    protected $fillable = [
        'academic_year_id',
        'extracurricular_id',
        'student_id',
        'nilai_angka',
        'predikat',
        'deskripsi',
        'status_keanggotaan',
    ];

    protected function casts(): array
    {
        return [
            'nilai_angka' => 'decimal:2',
            'predikat' => Predikat::class,
            'status_keanggotaan' => StatusKeanggotaan::class,
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function extracurricular(): BelongsTo
    {
        return $this->belongsTo(Extracurricular::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(EkskulAttendance::class, 'membership_id');
    }
}
