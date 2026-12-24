<?php

namespace App\Policies;

use App\Models\EkskulSession;
use App\Models\Extracurricular;
use App\Models\User;

class EkskulSessionPolicy
{
    public function viewAny(User $user, Extracurricular $ekskul): bool
    {
        return $user->can('view', $ekskul);
    }

    // Hanya admin dan pengurus yang boleh membuat pertemuan.
    public function create(User $user, Extracurricular $ekskul): bool
    {
        return $user->isAdmin()
            || ($user->isPengurus() && $user->can('view', $ekskul));
    }

    // Semua role yang memiliki akses ekskul boleh melihat jurnal.
    public function view(User $user, EkskulSession $sesi): bool
    {
        return $user->can('view', $sesi->extracurricular);
    }

    // Admin dan pengurus boleh mengedit pertemuan.
    public function update(User $user, EkskulSession $sesi): bool
    {
        return $user->isAdmin()
            || ($user->isPengurus() && $user->can('view', $sesi->extracurricular));
    }

    // Hanya admin yang boleh menghapus pertemuan.
    public function delete(User $user, EkskulSession $sesi): bool
    {
        return $user->isAdmin();
    }

    // Hanya admin dan pengurus yang boleh mengelola absensi.
    public function kelolaAbsensi(User $user, EkskulSession $sesi): bool
    {
        return $user->isAdmin()
            || ($user->isPengurus() && $user->can('view', $sesi->extracurricular));
    }
}
