<?php

namespace App\Models;

use App\Enums\Role;
use App\Enums\StatusAkun;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'username',
        'password',
        'role',
        'extracurricular_id',
        'status_akun',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',          // otomatis di-hash saat di-set
            'role' => Role::class,
            'status_akun' => StatusAkun::class,
        ];
    }

    /** Ekskul tempat user ini menjadi PENGURUS. */
    public function extracurricular(): BelongsTo
    {
        return $this->belongsTo(Extracurricular::class);
    }

    /** Ekskul yang DIBINA user ini (role pembina). */
    public function ekskulDibina(): HasMany
    {
        return $this->hasMany(Extracurricular::class, 'pembina_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isPembina(): bool
    {
        return $this->role === Role::Pembina;
    }

    public function isPengurus(): bool
    {
        return $this->role === Role::Pengurus;
    }

    public function isAktif(): bool
    {
        return $this->status_akun === StatusAkun::Aktif;
    }
}
