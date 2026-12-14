<?php

namespace App\Services;

use App\Models\Extracurricular;
use DomainException;
use Illuminate\Support\Facades\DB;

class ExtracurricularService
{
    public function __construct(private AuditLogService $audit)
    {
    }

    public function create(array $data): Extracurricular
    {
        return DB::transaction(function () use ($data) {
            $ekskul = Extracurricular::create($data);

            $this->audit->record('create', $ekskul, null, [
                'kode_ekskul' => $ekskul->kode_ekskul,
                'nama_ekskul' => $ekskul->nama_ekskul,
                'pembina_id' => $ekskul->pembina_id,
            ]);

            return $ekskul;
        });
    }

    public function update(Extracurricular $extracurricular, array $data): Extracurricular
    {
        return DB::transaction(function () use ($extracurricular, $data) {
            $ekskul = Extracurricular::lockForUpdate()->findOrFail($extracurricular->getKey());

            $ekskul->fill($data);
            $baru = $ekskul->getDirty();

            if ($baru === []) {
                return $ekskul;
            }

            $lama = [];
            foreach (array_keys($baru) as $kolom) {
                $lama[$kolom] = $ekskul->getOriginal($kolom);
            }

            $ekskul->save();
            $this->audit->record('update', $ekskul, $lama, $baru);

            return $ekskul;
        });
    }

    public function delete(Extracurricular $extracurricular): void
    {
        DB::transaction(function () use ($extracurricular) {
            $ekskul = Extracurricular::lockForUpdate()->findOrFail($extracurricular->getKey());

            if ($ekskul->memberships()->exists() || $ekskul->ekskulSessions()->exists()) {
                throw new DomainException(
                    'Ekskul ini sudah memiliki data keanggotaan atau pertemuan sehingga tidak dapat dihapus. '
                    .'Data historis dijaga untuk kebutuhan laporan.'
                );
            }

            if ($ekskul->pengurus()->exists()) {
                throw new DomainException(
                    'Masih ada pengurus yang ditugaskan di ekskul ini. Pindahkan atau nonaktifkan akun pengurus terlebih dahulu.'
                );
            }

            $this->audit->record('delete', $ekskul, [
                'kode_ekskul' => $ekskul->kode_ekskul,
                'nama_ekskul' => $ekskul->nama_ekskul,
                'pembina_id' => $ekskul->pembina_id,
            ], null);

            $ekskul->delete();
        });
    }
}
