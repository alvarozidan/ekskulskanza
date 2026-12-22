<?php

namespace App\Policies;

use App\Models\Extracurricular;
use App\Models\User;

class ExtracurricularPolicy
{
    /** Admin lolos semua pengecekan. Role lain lanjut ke method di bawah. */
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

    /** Boleh membuka halaman daftar; isi daftarnya difilter lewat scope visibleTo(). */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Extracurricular $ekskul): bool
    {
        return match (true) {
            $user->isPembina() => (int) $ekskul->pembina_id === (int) $user->id,
            $user->isPengurus() => (int) $user->extracurricular_id === (int) $ekskul->id,
            default => false,
        };
    }

    // Mengelola master data ekskul hanya hak admin (ditangani before()).
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Extracurricular $ekskul): bool
    {
        return false;
    }

    public function delete(User $user, Extracurricular $ekskul): bool
    {
        return false;
    }

    /** Input/ubah nilai akhir: hanya pembina ekskul tersebut (dan admin). Pengurus TIDAK boleh. */
    public function kelolaNilai(User $user, Extracurricular $ekskul): bool
    {
        return $user->isPembina() && $this->view($user, $ekskul);
    }
}
