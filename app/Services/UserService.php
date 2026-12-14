<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

class UserService
{
    public function __construct(private AuditLogService $audit)
    {
    }

    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $payload = $this->rapikan($data);

            $user = User::create($payload);

            // Password TIDAK boleh masuk log.
            $this->audit->record('create', $user, null, collect($payload)->except('password')->all());

            return $user;
        });
    }

    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor) {
            $user = User::lockForUpdate()->findOrFail($user->getKey());
            $payload = $this->rapikan($data);

            // Lapis pertahanan kedua (lapis pertama ada di UserRequest).
            if ($user->is($actor)
                && ($payload['role'] !== $user->role->value || $payload['status_akun'] !== $user->status_akun->value)) {
                throw new DomainException('Anda tidak dapat mengubah role atau status akun Anda sendiri.');
            }

            if ($payload['role'] !== Role::Pembina->value && $user->ekskulDibina()->exists()) {
                throw new DomainException(
                    'Pembina ini masih membina ekstrakurikuler. Ganti pembina pada ekskul terkait terlebih dahulu.'
                );
            }

            $user->fill($payload);
            $berubah = $user->getDirty();

            if ($berubah === []) {
                return $user;
            }

            $passwordBerubah = array_key_exists('password', $berubah);
            unset($berubah['password']);

            $lama = [];
            foreach (array_keys($berubah) as $kolom) {
                $lama[$kolom] = $user->getRawOriginal($kolom);
            }

            $baru = $berubah;
            if ($passwordBerubah) {
                $baru['password'] = '[diubah]';
            }

            $user->save();
            $this->audit->record('update', $user, $lama ?: null, $baru);

            return $user;
        });
    }

    /** Aturan data yang selalu berlaku, apa pun isi form. */
    private function rapikan(array $data): array
    {
        // Hanya pengurus yang terikat ke satu ekskul.
        if ($data['role'] !== Role::Pengurus->value) {
            $data['extracurricular_id'] = null;
        }

        // Password kosong saat edit berarti "jangan diubah".
        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }
}
