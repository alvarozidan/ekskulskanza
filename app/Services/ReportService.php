<?php

namespace App\Services;

use App\Enums\JenisLaporan;
use App\Enums\StatusKeanggotaan;
use App\Models\AcademicYear;
use App\Models\EkskulSession;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMembership;
use Illuminate\Support\Facades\Storage;

class ReportService
{
    public function __construct(private GradeService $grades) {}

    /** @return array{kolom: string[], lebar: int[], baris: array<int, array>, ringkasan?: array<string, int|float|string>} */
    public function susun(Extracurricular $ekskul, AcademicYear $periode, JenisLaporan $jenis): array
    {
        return match ($jenis) {
            JenisLaporan::Absensi => $this->absensi($ekskul, $periode),
            JenisLaporan::Nilai => $this->nilai($ekskul, $periode),
            JenisLaporan::Pertemuan => $this->pertemuan($ekskul, $periode),
        };
    }

    private function absensi(Extracurricular $ekskul, AcademicYear $periode): array
    {
        $hitung = fn (string $status) => fn ($q) => $q->where('status', $status);

        $anggota = ExtracurricularMembership::query()
            ->where('extracurricular_memberships.extracurricular_id', $ekskul->id)
            ->where('extracurricular_memberships.academic_year_id', $periode->id)
            ->where(fn ($q) => $q
                ->where('extracurricular_memberships.status_keanggotaan', StatusKeanggotaan::Aktif->value)
                ->orWhereHas('attendances'))
            ->join('students', 'students.id', '=', 'extracurricular_memberships.student_id')
            ->orderBy('students.nama_siswa')
            ->select('extracurricular_memberships.*')
            ->with(['student.classHistories' => fn ($q) => $q->where('academic_year_id', $periode->id)])
            ->withCount([
                'attendances as h' => $hitung('H'),
                'attendances as s' => $hitung('S'),
                'attendances as i' => $hitung('I'),
                'attendances as a' => $hitung('A'),
            ])
            ->get();

        $totalHadir = (int) $anggota->sum('h');
        $totalSakit = (int) $anggota->sum('s');
        $totalIzin = (int) $anggota->sum('i');
        $totalAlpa = (int) $anggota->sum('a');
        $totalPresensi = $totalHadir + $totalSakit + $totalIzin + $totalAlpa;
        $jumlahPertemuan = EkskulSession::query()
            ->where('extracurricular_id', $ekskul->id)
            ->where('academic_year_id', $periode->id)
            ->count();

        return [
            'kolom' => [
                'No', 'NISN', 'Nama Siswa', 'Kelas', 'Presensi Tercatat',
                'Hadir', 'Sakit', 'Izin', 'Alpa', 'Kehadiran', 'Evaluasi',
            ],
            'lebar' => [7, 17, 30, 10, 19, 10, 10, 10, 10, 14, 20],
            'ringkasan' => [
                'Jumlah Anggota' => $anggota->count(),
                'Jumlah Pertemuan' => $jumlahPertemuan,
                'Total Presensi' => $totalPresensi,
                'Hadir' => $totalHadir,
                'Sakit' => $totalSakit,
                'Izin' => $totalIzin,
                'Alpa' => $totalAlpa,
                'Rata-rata Kehadiran' => $totalPresensi > 0 ? $totalHadir / $totalPresensi : 0,
            ],
            'baris' => $anggota->values()->map(function ($m, $no) {
                $total = (int) $m->h + (int) $m->s + (int) $m->i + (int) $m->a;
                $persentase = $total > 0 ? (int) $m->h / $total : null;

                return [
                    $no + 1,
                    (string) $m->student->nisn,
                    $m->student->nama_siswa,
                    $m->student->classHistories->first()?->kelas ?? '-',
                    $total,
                    (int) $m->h,
                    (int) $m->s,
                    (int) $m->i,
                    (int) $m->a,
                    $persentase,
                    $persentase === null ? 'Belum ada data' : match (true) {
                        $persentase >= 0.90 => 'Sangat baik',
                        $persentase >= 0.80 => 'Baik',
                        $persentase >= 0.75 => 'Cukup',
                        default => 'Perlu evaluasi',
                    },
                ];
            })->all(),
        ];
    }

    private function nilai(Extracurricular $ekskul, AcademicYear $periode): array
    {
        $anggota = $this->grades->daftarAnggota($ekskul, $periode);

        return [
            'kolom' => ['No', 'NISN', 'Nama Siswa', 'Kelas', 'Predikat', 'Keterangan'],
            'lebar' => [7, 17, 30, 10, 14, 24],
            'baris' => $anggota->values()->map(fn ($m, $no) => [
                $no + 1,
                (string) $m->student->nisn,
                $m->student->nama_siswa,
                $m->student->classHistories->first()?->kelas ?? '-',
                $m->predikat?->value ?? '-',
                $m->predikat?->label() ?? 'Belum dinilai',
            ])->all(),
        ];
    }

    private function pertemuan(Extracurricular $ekskul, AcademicYear $periode): array
    {
        ini_set('memory_limit', '512M');
        set_time_limit(120);

        $sesi = EkskulSession::query()
            ->where('extracurricular_id', $ekskul->id)
            ->where('academic_year_id', $periode->id)
            ->with('photos')
            ->withCount([
                'attendances as tercatat',
                'attendances as hadir' => fn ($q) => $q->where('status', 'H'),
            ])
            ->orderBy('tanggal')
            ->orderBy('sesi_ke')
            ->get();

        return [
            'kolom' => ['No', 'Tanggal', 'Sesi', 'Materi Kegiatan', 'Hadir', 'Presensi Tercatat', 'Foto'],
            'lebar' => [7, 15, 8, 50, 12, 20, 8],
            'baris' => $sesi->values()->map(fn ($s, $no) => [
                $no + 1,
                $s->tanggal->format('d-m-Y'),
                (int) $s->sesi_ke,
                $s->materi_kegiatan ?: '-',
                (int) $s->hadir,
                (int) $s->tercatat,
                $s->photos->count(),
            ])->all(),
            'dokumentasi' => $sesi->filter(fn ($s) => $s->photos->isNotEmpty())
                ->map(fn ($s) => [
                    'judul' => $s->tanggal->format('d-m-Y') . ' · Sesi ' . $s->sesi_ke,
                    'foto' => $s->photos->pluck('path')
                        ->filter(fn ($p) => Storage::disk('local')->exists($p))
                        ->map(fn ($p) => 'data:image/jpeg;base64,' . base64_encode(Storage::disk('local')->get($p)))
                        ->all(),
                ])->values()->all(),
        ];
    }
}
