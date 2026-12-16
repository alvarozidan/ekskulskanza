<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Student;
use App\Models\StudentClassHistory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class StudentService
{
    private const KOLOM = ['nisn', 'nama_siswa', 'jenis_kelamin', 'status_aktif'];

    public function __construct(private AuditLogService $audit)
    {
    }

    public function create(array $data): Student
    {
        return DB::transaction(function () use ($data) {
            $payload = Arr::only($data, self::KOLOM);
            $student = Student::create($payload);

            $this->audit->record('create', $student, null, $payload);
            $this->simpanKelas($student, $data['kelas'] ?? null);

            return $student;
        });
    }

    public function update(Student $student, array $data): Student
    {
        return DB::transaction(function () use ($student, $data) {
            $student = Student::lockForUpdate()->findOrFail($student->getKey());

            $student->fill(Arr::only($data, self::KOLOM));
            $baru = $student->getDirty();

            if ($baru !== []) {
                $lama = [];
                foreach (array_keys($baru) as $kolom) {
                    $lama[$kolom] = $student->getRawOriginal($kolom);
                }

                $student->save();
                $this->audit->record('update', $student, $lama, $baru);
            }

            // Kelas diproses terpisah: bisa saja hanya kelas yang berubah.
            $this->simpanKelas($student, $data['kelas'] ?? null);

            return $student;
        });
    }

    /** Simpan kelas untuk periode AKTIF. Kosong = tidak diubah. */
    private function simpanKelas(Student $student, ?string $kelas): void
    {
        $periode = AcademicYear::active()->first();

        if ($kelas === null || $kelas === '' || ! $periode) {
            return;
        }

        $riwayat = StudentClassHistory::where('student_id', $student->id)
            ->where('academic_year_id', $periode->id)
            ->first();

        if ($riwayat?->kelas === $kelas) {
            return;
        }

        $kelasLama = $riwayat?->kelas;

        $riwayat = StudentClassHistory::updateOrCreate(
            ['student_id' => $student->id, 'academic_year_id' => $periode->id],
            ['kelas' => $kelas],
        );

        $this->audit->record(
            $kelasLama === null ? 'create' : 'update',
            $riwayat,
            $kelasLama === null ? null : ['kelas' => $kelasLama],
            ['kelas' => $kelas, 'academic_year_id' => $periode->id],
        );
    }
}
