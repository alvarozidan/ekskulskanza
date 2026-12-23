<?php

namespace App\Policies;

use App\Models\Extracurricular;
use App\Models\User;

class ExtracurricularPolicy
{
    public function before(User $user, string $ability): ?bool
    {
        return $user->isAdmin() ? true : null;
    }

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

    public function kelolaNilai(User $user, Extracurricular $ekskul): bool
    {
        return $user->isPembina() && $this->view($user, $ekskul);
    }

    public function unduhLaporan(User $user, Extracurricular $ekskul): bool
    {
        return $this->view($user, $ekskul);
    }
}
