<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EkskulSession extends Model
{
    protected $fillable = [
        'academic_year_id',
        'extracurricular_id',
        'tanggal',
        'sesi_ke',
        'materi_kegiatan',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date:Y-m-d'];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function extracurricular(): BelongsTo
    {
        return $this->belongsTo(Extracurricular::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(EkskulAttendance::class, 'session_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(EkskulSessionPhoto::class, 'session_id');
    }
}
