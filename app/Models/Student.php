<?php

namespace App\Models;

use App\Enums\JenisKelamin;
use App\Enums\StatusSiswa;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = ['nisn', 'nama_siswa', 'jenis_kelamin', 'status_aktif'];

    protected function casts(): array
    {
        return [
            'jenis_kelamin' => JenisKelamin::class,
            'status_aktif' => StatusSiswa::class,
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

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', StatusSiswa::Aktif->value);
    }

    /** Pencarian berdasarkan NISN atau nama. Dipakai di halaman daftar siswa. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        return $query->when($term, function (Builder $q) use ($term) {
            $q->where(function (Builder $w) use ($term) {
                $w->where('nisn', 'like', "%{$term}%")
                  ->orWhere('nama_siswa', 'like', "%{$term}%");
            });
        });
    }
}
