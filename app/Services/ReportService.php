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

    /** @return array{kolom: string[], lebar: int[], baris: array<int, array>} */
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
        $hitung = fn(string $status) => fn($q) => $q->where('status', $status);

        $anggota = ExtracurricularMembership::query()
            ->where('extracurricular_memberships.extracurricular_id', $ekskul->id)
            ->where('extracurricular_memberships.academic_year_id', $periode->id)
            ->where(fn($q) => $q
                ->where('extracurricular_memberships.status_keanggotaan', StatusKeanggotaan::Aktif->value)
                ->orWhereHas('attendances'))
            ->join('students', 'students.id', '=', 'extracurricular_memberships.student_id')
            ->orderBy('students.nama_siswa')
            ->select('extracurricular_memberships.*')
            ->with(['student.classHistories' => fn($q) => $q->where('academic_year_id', $periode->id)])
            ->withCount([
                'attendances as h' => $hitung('H'),
                'attendances as s' => $hitung('S'),
                'attendances as i' => $hitung('I'),
                'attendances as a' => $hitung('A'),
            ])
            ->get();

        return [
            'kolom' => ['No', 'NISN', 'Nama Siswa', 'Kelas', 'H', 'S', 'I', 'A', '% Hadir'],
            'lebar' => [6, 16, 32, 8, 6, 6, 6, 6, 10],
            'baris' => $anggota->values()->map(function ($m, $no) {
                $total = $m->h + $m->s + $m->i + $m->a;

                return [
                    $no + 1,
                    $m->student->nisn,
                    $m->student->nama_siswa,
                    $m->student->classHistories->first()?->kelas ?? '-',
                    (int) $m->h,
                    (int) $m->s,
                    (int) $m->i,
                    (int) $m->a,
                    $total ? round($m->h / $total * 100, 1) . '%' : '-',
                ];
            })->all(),
        ];
    }

    private function nilai(Extracurricular $ekskul, AcademicYear $periode): array
    {
        $anggota = $this->grades->daftarAnggota($ekskul, $periode);

        return [
            'kolom' => ['No', 'NISN', 'Nama Siswa', 'Kelas', 'Predikat', 'Keterangan'],
            'lebar' => [6, 16, 32, 8, 10, 16],
            'baris' => $anggota->values()->map(fn($m, $no) => [
                $no + 1,
                $m->student->nisn,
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
                'attendances as hadir' => fn($q) => $q->where('status', 'H'),
            ])
            ->orderBy('tanggal')
            ->orderBy('sesi_ke')
            ->get();

        return [
            'kolom' => ['No', 'Tanggal', 'Sesi', 'Materi Kegiatan', 'Hadir', 'Tercatat', 'Foto'],
            'lebar' => [6, 14, 6, 50, 8, 10, 6],
            'baris' => $sesi->values()->map(fn($s, $no) => [
                $no + 1,
                $s->tanggal->format('d-m-Y'),
                (int) $s->sesi_ke,
                $s->materi_kegiatan ?: '-',
                (int) $s->hadir,
                (int) $s->tercatat,
                $s->photos->count(),
            ])->all(),
            'dokumentasi' => $sesi->filter(fn($s) => $s->photos->isNotEmpty())
                ->map(fn($s) => [
                    'judul' => $s->tanggal->format('d-m-Y') . ' · Sesi ' . $s->sesi_ke,
                    'foto' => $s->photos->pluck('path')
                        ->filter(fn($p) => Storage::disk('local')->exists($p))
                        ->map(fn($p) => 'data:image/jpeg;base64,' . base64_encode(Storage::disk('local')->get($p)))
                        ->all(),
                ])->values()->all(),
        ];
    }
}
