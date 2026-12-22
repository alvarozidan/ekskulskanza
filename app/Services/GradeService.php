<?php

namespace App\Services;

use App\Enums\StatusKeanggotaan;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMembership;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class GradeService
{
    public function __construct(private AuditLogService $audit)
    {
    }

    /**
     * Anggota yang boleh dinilai pada ekskul + periode ini.
     * Sumber kebenaran tunggal: dipakai untuk menampilkan form DAN memvalidasi kiriman.
     * Anggota aktif, ATAU yang sudah punya predikat (supaya nilai lama tidak hilang dari layar).
     *
     * @return Collection<int, ExtracurricularMembership>
     */
    public function daftarAnggota(Extracurricular $ekskul, AcademicYear $periode): Collection
    {
        return ExtracurricularMembership::query()
            ->where('extracurricular_memberships.extracurricular_id', $ekskul->id)
            ->where('extracurricular_memberships.academic_year_id', $periode->id)
            ->where(function ($q) {
                $q->where('extracurricular_memberships.status_keanggotaan', StatusKeanggotaan::Aktif->value)
                    ->orWhereNotNull('extracurricular_memberships.predikat');
            })
            ->join('students', 'students.id', '=', 'extracurricular_memberships.student_id')
            ->orderBy('students.nama_siswa')
            ->select('extracurricular_memberships.*')
            ->with(['student.classHistories' => fn ($q) => $q->where('academic_year_id', $periode->id)])
            ->get();
    }

    /**
     * Simpan predikat banyak anggota sekaligus.
     *
     * @param  array<int|string, array{predikat?:?string}>  $nilai  kunci = membership_id
     * @return array{diubah:int, tetap:int}
     */
    public function simpan(Extracurricular $ekskul, AcademicYear $periode, array $nilai): array
    {
        return DB::transaction(function () use ($ekskul, $periode, $nilai) {
            $p = AcademicYear::lockForUpdate()->findOrFail($periode->getKey());

            if ($p->is_locked) {
                throw new DomainException(
                    'Periode '.$p->label().' terkunci, nilai tidak dapat diubah. Buka kunci terlebih dahulu.'
                );
            }

            // Setiap membership_id yang dikirim HARUS ada di daftar sah ekskul + periode ini.
            $idSah = $this->daftarAnggota($ekskul, $p)->pluck('id')->all();
            $idDikirim = array_map('intval', array_keys($nilai));

            if (array_diff($idDikirim, $idSah) !== []) {
                throw new DomainException('Data anggota tidak sesuai dengan ekskul dan periode ini. Muat ulang halaman lalu coba lagi.');
            }

            $anggota = ExtracurricularMembership::whereIn('id', $idDikirim)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $hasil = ['diubah' => 0, 'tetap' => 0];

            foreach ($nilai as $membershipId => $baris) {
                // Baris tanpa field predikat dianggap tidak diubah (bukan dikosongkan).
                if (! array_key_exists('predikat', $baris)) {
                    $hasil['tetap']++;

                    continue;
                }

                $m = $anggota->get((int) $membershipId);
                $predikatBaru = $baris['predikat'] ?: null;
                $predikatLama = $m->predikat?->value;

                if ($predikatLama === $predikatBaru) {
                    $hasil['tetap']++;

                    continue;
                }

                $m->update(['predikat' => $predikatBaru]);
                $this->audit->record('update', $m, ['predikat' => $predikatLama], ['predikat' => $predikatBaru]);
                $hasil['diubah']++;
            }

            return $hasil;
        });
    }
}
