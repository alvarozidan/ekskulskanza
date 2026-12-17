<?php

namespace App\Services;

use App\Enums\StatusKeanggotaan;
use App\Models\AcademicYear;
use App\Models\EkskulAttendance;
use App\Models\EkskulSession;
use App\Models\ExtracurricularMembership;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(private AuditLogService $audit)
    {
    }

    /**
     * Anggota yang boleh diabsen pada satu pertemuan.
     * Sumber kebenaran tunggal: dipakai untuk menampilkan form DAN memvalidasi kiriman.
     *
     * - harus se-ekskul dan se-periode dengan pertemuan
     * - berstatus aktif, ATAU sudah punya catatan absensi di pertemuan ini
     *   (supaya riwayat anggota yang sudah keluar tidak hilang dari layar)
     *
     * @return Collection<int, ExtracurricularMembership>
     */
    public function daftarAnggota(EkskulSession $sesi): Collection
    {
        return ExtracurricularMembership::query()
            ->where('extracurricular_memberships.extracurricular_id', $sesi->extracurricular_id)
            ->where('extracurricular_memberships.academic_year_id', $sesi->academic_year_id)
            ->where(function ($q) use ($sesi) {
                $q->where('extracurricular_memberships.status_keanggotaan', StatusKeanggotaan::Aktif->value)
                    ->orWhereHas('attendances', fn ($a) => $a->where('session_id', $sesi->id));
            })
            ->join('students', 'students.id', '=', 'extracurricular_memberships.student_id')
            ->orderBy('students.nama_siswa')
            ->select('extracurricular_memberships.*')
            ->with(['student.classHistories' => fn ($q) => $q->where('academic_year_id', $sesi->academic_year_id)])
            ->get();
    }

    /**
     * Simpan absensi satu pertemuan.
     *
     * @param  array<int|string, array{status:string, catatan?:?string}>  $absensi  kunci = membership_id
     * @return array{baru:int, diubah:int, tetap:int}
     */
    public function save(EkskulSession $sesi, array $absensi): array
    {
        try {
            return DB::transaction(function () use ($sesi, $absensi) {
                $s = EkskulSession::lockForUpdate()->findOrFail($sesi->getKey());
                $periode = AcademicYear::lockForUpdate()->findOrFail($s->academic_year_id);

                if ($periode->is_locked) {
                    throw new DomainException(
                        'Periode '.$periode->label().' terkunci, absensi tidak dapat diubah. Buka kunci terlebih dahulu.'
                    );
                }

                // Setiap membership_id yang dikirim HARUS ada di daftar sah pertemuan ini.
                $idSah = $this->daftarAnggota($s)->pluck('id')->all();
                $idDikirim = array_map('intval', array_keys($absensi));

                if (array_diff($idDikirim, $idSah) !== []) {
                    throw new DomainException('Data anggota tidak sesuai dengan pertemuan ini. Muat ulang halaman lalu coba lagi.');
                }

                $lama = EkskulAttendance::where('session_id', $s->id)
                    ->whereIn('membership_id', $idDikirim)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('membership_id');

                $hasil = ['baru' => 0, 'diubah' => 0, 'tetap' => 0];

                foreach ($absensi as $membershipId => $baris) {
                    $membershipId = (int) $membershipId;
                    $status = $baris['status'];
                    $catatan = trim((string) ($baris['catatan'] ?? '')) ?: null;
                    $ada = $lama->get($membershipId);

                    if ($ada === null) {
                        $baru = EkskulAttendance::create([
                            'session_id' => $s->id,
                            'membership_id' => $membershipId,
                            'status' => $status,
                            'catatan' => $catatan,
                        ]);

                        $this->audit->record('create', $baru, null, [
                            'session_id' => $s->id,
                            'membership_id' => $membershipId,
                            'status' => $status,
                            'catatan' => $catatan,
                        ]);
                        $hasil['baru']++;

                        continue;
                    }

                    $ada->fill(['status' => $status, 'catatan' => $catatan]);
                    $berubah = $ada->getDirty();

                    if ($berubah === []) {
                        $hasil['tetap']++;

                        continue;
                    }

                    $sebelum = [];
                    foreach (array_keys($berubah) as $kolom) {
                        $sebelum[$kolom] = $ada->getRawOriginal($kolom);
                    }

                    $ada->save();
                    $this->audit->record('update', $ada, $sebelum, $berubah);
                    $hasil['diubah']++;
                }

                return $hasil;
            });
        } catch (UniqueConstraintViolationException) {
            // Dua orang menyimpan absensi baru di pertemuan yang sama pada detik yang sama.
            throw new DomainException('Absensi sedang diubah pengguna lain. Muat ulang halaman lalu coba lagi.');
        }
    }
}
