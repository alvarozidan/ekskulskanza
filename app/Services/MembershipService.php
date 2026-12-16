<?php

namespace App\Services;

use App\Enums\StatusKeanggotaan;
use App\Enums\StatusSiswa;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMembership;
use App\Models\Student;
use DomainException;
use Illuminate\Support\Facades\DB;

class MembershipService
{
    public function __construct(private AuditLogService $audit)
    {
    }

    /**
     * Daftarkan banyak siswa sekaligus.
     *
     * @param  array<int, int>  $studentIds
     * @return array{ditambahkan:int, diaktifkan:int, dilewati:int}
     */
    public function register(Extracurricular $ekskul, AcademicYear $periode, array $studentIds): array
    {
        return DB::transaction(function () use ($ekskul, $periode, $studentIds) {
            $this->pastikanPeriodeBisaDiubah($periode->getKey());

            // Hanya siswa berstatus aktif yang diterima, apa pun isi request.
            $siswa = Student::aktif()->whereIn('id', $studentIds)->get();

            $hasil = [
                'ditambahkan' => 0,
                'diaktifkan' => 0,
                'dilewati' => count($studentIds) - $siswa->count(),
            ];

            foreach ($siswa as $student) {
                $kunci = [
                    'academic_year_id' => $periode->id,
                    'extracurricular_id' => $ekskul->id,
                    'student_id' => $student->id,
                ];

                $keanggotaan = ExtracurricularMembership::where($kunci)->lockForUpdate()->first();

                if ($keanggotaan === null) {
                    $baru = ExtracurricularMembership::create(
                        $kunci + ['status_keanggotaan' => StatusKeanggotaan::Aktif->value]
                    );
                    $this->audit->record('create', $baru, null, $kunci + ['status_keanggotaan' => 'aktif']);
                    $hasil['ditambahkan']++;
                } elseif ($keanggotaan->status_keanggotaan === StatusKeanggotaan::Keluar) {
                    $this->ubahStatus($keanggotaan, StatusKeanggotaan::Aktif);
                    $hasil['diaktifkan']++;
                } else {
                    $hasil['dilewati']++; // sudah anggota aktif
                }
            }

            return $hasil;
        });
    }

    /** Keluarkan atau aktifkan kembali satu anggota. Data tidak dihapus. */
    public function ubahStatus(ExtracurricularMembership $membership, StatusKeanggotaan $statusBaru): ExtracurricularMembership
    {
        return DB::transaction(function () use ($membership, $statusBaru) {
            $m = ExtracurricularMembership::lockForUpdate()->findOrFail($membership->getKey());

            $this->pastikanPeriodeBisaDiubah($m->academic_year_id);

            if ($m->status_keanggotaan === $statusBaru) {
                return $m;
            }

            if ($statusBaru === StatusKeanggotaan::Aktif && $m->student->status_aktif !== StatusSiswa::Aktif) {
                throw new DomainException(
                    'Siswa ini sudah tidak berstatus aktif, sehingga tidak dapat diaktifkan kembali sebagai anggota.'
                );
            }

            $lama = $m->status_keanggotaan->value;
            $m->update(['status_keanggotaan' => $statusBaru->value]);

            $this->audit->record(
                $statusBaru === StatusKeanggotaan::Aktif ? 'reactivate' : 'leave',
                $m,
                ['status_keanggotaan' => $lama],
                ['status_keanggotaan' => $statusBaru->value],
            );

            return $m;
        });
    }

    /** Kunci baris periode lalu tolak jika terkunci. Wajib dipanggil di dalam transaction. */
    private function pastikanPeriodeBisaDiubah(int $periodeId): void
    {
        $periode = AcademicYear::lockForUpdate()->findOrFail($periodeId);

        if ($periode->is_locked) {
            throw new DomainException(
                'Periode '.$periode->label().' terkunci, keanggotaan tidak dapat diubah. Buka kunci terlebih dahulu.'
            );
        }
    }
}
