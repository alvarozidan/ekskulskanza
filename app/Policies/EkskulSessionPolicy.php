<?php

namespace App\Policies;

use App\Models\EkskulSession;
use App\Models\Extracurricular;
use App\Models\User;

class EkskulSessionPolicy
{
    /**
     * Semua pengecekan "milik ekskul mana" diteruskan ke ExtracurricularPolicy::view,
     * jadi aturan akses ekskul hanya ditulis di satu tempat (admin lolos lewat before()).
     */
    public function viewAny(User $user, Extracurricular $ekskul): bool
    {
        return $user->can('view', $ekskul);
    }

    /** Admin, pembina, dan pengurus ekskul tersebut boleh membuat pertemuan. */
    public function create(User $user, Extracurricular $ekskul): bool
    {
        return $user->can('view', $ekskul);
    }

    public function view(User $user, EkskulSession $sesi): bool
    {
        return $user->can('view', $sesi->extracurricular);
    }

    /** Mengubah/menghapus: admin atau pembina ekskul tersebut. Pengurus tidak boleh. */
    public function update(User $user, EkskulSession $sesi): bool
    {
        return $user->isAdmin()
            || ($user->isPembina() && $user->can('view', $sesi->extracurricular));
    }

    public function delete(User $user, EkskulSession $sesi): bool
    {
        return $this->update($user, $sesi);
    }

    public function kelolaAbsensi(User $user, EkskulSession $sesi): bool
    {
        return $user->can('view', $sesi->extracurricular);
    }
}
