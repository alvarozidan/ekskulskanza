<?php

namespace App\Services;

use App\Models\AcademicYear;
use DomainException;
use Illuminate\Support\Facades\DB;

class AcademicYearService
{
    public function __construct(private AuditLogService $audit)
    {
    }

    public function create(array $data): AcademicYear
    {
        return DB::transaction(function () use ($data) {
            // is_active dan is_locked sengaja diisi di sini, bukan dari input form.
            $year = AcademicYear::create([
                'tahun_ajaran' => $data['tahun_ajaran'],
                'semester' => $data['semester'],
                'is_active' => false,
                'is_locked' => false,
            ]);

            $this->audit->record('create', $year, null, [
                'tahun_ajaran' => $data['tahun_ajaran'],
                'semester' => $data['semester'],
            ]);

            return $year;
        });
    }

    public function update(AcademicYear $academicYear, array $data): AcademicYear
    {
        return DB::transaction(function () use ($academicYear, $data) {
            $year = $this->segarkan($academicYear);

            if ($year->is_locked) {
                throw new DomainException('Periode terkunci dan tidak dapat diubah. Buka kunci terlebih dahulu.');
            }

            $year->fill([
                'tahun_ajaran' => $data['tahun_ajaran'],
                'semester' => $data['semester'],
            ]);

            if (! $year->isDirty()) {
                return $year;
            }

            $baru = $year->getDirty();
            $lama = [];
            foreach (array_keys($baru) as $kolom) {
                $lama[$kolom] = $year->getOriginal($kolom);
            }

            $year->save();
            $this->audit->record('update', $year, $lama, $baru);

            return $year;
        });
    }

    /**
     * Jadikan satu periode aktif, nonaktifkan yang lain. Dijamin hanya ada satu yang aktif.
     */
    public function activate(AcademicYear $academicYear): AcademicYear
    {
        return DB::transaction(function () use ($academicYear) {
            $year = $this->segarkan($academicYear);

            if ($year->is_locked) {
                throw new DomainException('Periode terkunci tidak dapat diaktifkan. Buka kunci terlebih dahulu.');
            }

            if ($year->is_active) {
                return $year;
            }

            // Kunci baris yang sedang aktif agar tidak balapan dengan admin lain.
            $sebelumnya = AcademicYear::where('is_active', true)->lockForUpdate()->get();

            foreach ($sebelumnya as $lama) {
                $lama->update(['is_active' => false]);
                $this->audit->record('deactivate', $lama, ['is_active' => true], ['is_active' => false]);
            }

            $year->update(['is_active' => true]);
            $this->audit->record('activate', $year, ['is_active' => false], ['is_active' => true]);

            return $year;
        });
    }

    public function lock(AcademicYear $academicYear): AcademicYear
    {
        return DB::transaction(function () use ($academicYear) {
            $year = $this->segarkan($academicYear);

            if ($year->is_active) {
                throw new DomainException('Periode aktif tidak dapat dikunci. Aktifkan periode lain terlebih dahulu.');
            }

            if ($year->is_locked) {
                return $year;
            }

            $year->update(['is_locked' => true]);
            $this->audit->record('lock', $year, ['is_locked' => false], ['is_locked' => true]);

            return $year;
        });
    }

    public function unlock(AcademicYear $academicYear): AcademicYear
    {
        return DB::transaction(function () use ($academicYear) {
            $year = $this->segarkan($academicYear);

            if (! $year->is_locked) {
                return $year;
            }

            $year->update(['is_locked' => false]);
            $this->audit->record('unlock', $year, ['is_locked' => true], ['is_locked' => false]);

            return $year;
        });
    }

    public function delete(AcademicYear $academicYear): void
    {
        DB::transaction(function () use ($academicYear) {
            $year = $this->segarkan($academicYear);

            if ($year->is_locked) {
                throw new DomainException('Periode terkunci tidak dapat dihapus.');
            }

            if ($year->is_active) {
                throw new DomainException('Periode aktif tidak dapat dihapus.');
            }

            $punyaData = $year->classHistories()->exists()
                || $year->memberships()->exists()
                || $year->ekskulSessions()->exists();

            if ($punyaData) {
                throw new DomainException(
                    'Periode ini sudah memiliki data (riwayat kelas, keanggotaan, atau pertemuan) '
                    .'sehingga tidak dapat dihapus. Data historis dijaga untuk kebutuhan laporan.'
                );
            }

            $this->audit->record('delete', $year, [
                'tahun_ajaran' => $year->tahun_ajaran,
                'semester' => $year->semester,
            ], null);

            $year->delete();
        });
    }

    /** Baca ulang dari database + kunci baris, supaya keputusan memakai data terbaru. */
    private function segarkan(AcademicYear $year): AcademicYear
    {
        return AcademicYear::lockForUpdate()->findOrFail($year->getKey());
    }
}
