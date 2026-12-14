<?php

namespace App\Models;

use App\Enums\Semester;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    protected $fillable = ['tahun_ajaran', 'semester', 'is_active', 'is_locked'];

    protected function casts(): array
    {
        return [
            'semester' => Semester::class,
            'is_active' => 'boolean',
            'is_locked' => 'boolean',
        ];
    }

    public function classHistories(): HasMany
    {
        return $this->hasMany(StudentClassHistory::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ExtracurricularMembership::class);
    }

    public function ekskulSessions(): HasMany
    {
        return $this->hasMany(EkskulSession::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Contoh: "2026/2027 Ganjil" */
    public function label(): string
    {
        return $this->tahun_ajaran.' '.$this->semester->value;
    }
}
