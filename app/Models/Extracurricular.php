<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Extracurricular extends Model
{
    protected $fillable = ['kode_ekskul', 'nama_ekskul', 'pembina_id'];

    public function pembina(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembina_id');
    }

    /** User ber-role pengurus yang ditugaskan di ekskul ini. */
    public function pengurus(): HasMany
    {
        return $this->hasMany(User::class, 'extracurricular_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(ExtracurricularMembership::class);
    }

    public function ekskulSessions(): HasMany
    {
        return $this->hasMany(EkskulSession::class);
    }

    /** Batasi query ke ekskul yang boleh dilihat user. Dipakai di setiap daftar. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => $query,
            $user->isPembina() => $query->where('pembina_id', $user->id),
            // Pengurus tanpa ekskul (null) tidak mendapat baris apa pun.
            default => $query->where('id', $user->extracurricular_id),
        };
    }
}
