<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\EkskulSession;
use App\Models\Extracurricular;
use App\Models\User;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EkskulSessionService
{
    private const KOLOM = ['tanggal', 'sesi_ke', 'materi_kegiatan'];

    public function __construct(private AuditLogService $audit) {}

    public function create(Extracurricular $ekskul, array $data, User $actor): EkskulSession
    {
        try {
            return DB::transaction(function () use ($ekskul, $data, $actor) {
                $periode = AcademicYear::active()->lockForUpdate()->first();

                if (! $periode) {
                    throw new DomainException('Belum ada periode aktif. Aktifkan periode terlebih dahulu.');
                }

                $this->pastikanTidakTerkunci($periode);

                $payload = Arr::only($data, self::KOLOM);
                $relasi = ['academic_year_id' => $periode->id, 'extracurricular_id' => $ekskul->id];

                $sesi = EkskulSession::create($payload + $relasi + ['created_by' => $actor->id]);

                $this->audit->record('create', $sesi, null, $payload + $relasi);

                return $sesi;
            });
        } catch (UniqueConstraintViolationException) {
            throw new DomainException('Pertemuan dengan tanggal dan sesi yang sama sudah ada.');
        }
    }

    public function update(EkskulSession $sesi, array $data): EkskulSession
    {
        try {
            return DB::transaction(function () use ($sesi, $data) {
                $s = EkskulSession::lockForUpdate()->findOrFail($sesi->getKey());
                $this->pastikanTidakTerkunci(AcademicYear::lockForUpdate()->findOrFail($s->academic_year_id));

                $s->fill(Arr::only($data, self::KOLOM));
                $baru = $s->getDirty();

                if ($baru === []) {
                    return $s;
                }

                $lama = [];
                foreach (array_keys($baru) as $kolom) {
                    $lama[$kolom] = $s->getRawOriginal($kolom);
                }

                $s->save();
                $this->audit->record('update', $s, $lama, $baru);

                return $s;
            });
        } catch (UniqueConstraintViolationException) {
            throw new DomainException('Pertemuan dengan tanggal dan sesi yang sama sudah ada.');
        }
    }

    public function delete(EkskulSession $sesi): void
    {
        $paths = DB::transaction(function () use ($sesi) {
            $s = EkskulSession::lockForUpdate()->findOrFail($sesi->getKey());
            $this->pastikanTidakTerkunci(AcademicYear::lockForUpdate()->findOrFail($s->academic_year_id));

            if ($s->attendances()->exists()) {
                throw new DomainException(
                    'Pertemuan ini sudah memiliki data absensi sehingga tidak dapat dihapus. '
                        . 'Data historis dijaga untuk kebutuhan laporan.'
                );
            }

            $this->audit->record('delete', $s, [
                'tanggal' => $s->tanggal->toDateString(),
                'sesi_ke' => $s->sesi_ke,
                'materi_kegiatan' => $s->materi_kegiatan,
                'extracurricular_id' => $s->extracurricular_id,
                'academic_year_id' => $s->academic_year_id,
            ], null);

            $paths = $s->photos()->pluck('path')->all();
            $s->delete();

            return $paths;
        });

        Storage::disk('local')->delete($paths);
    }

    private function pastikanTidakTerkunci(AcademicYear $periode): void
    {
        if ($periode->is_locked) {
            throw new DomainException(
                'Periode ' . $periode->label() . ' terkunci, pertemuan tidak dapat diubah. Buka kunci terlebih dahulu.'
            );
        }
    }
}
