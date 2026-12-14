<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\AcademicYear;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMembership;
use App\Models\Student;
use App\Models\StudentClassHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $periode = AcademicYear::active()->firstOrFail();

            // 1. Pembina dulu, karena extracurriculars.pembina_id butuh user yang sudah ada.
            $pembina1 = $this->buatUser('Budi Santoso', 'pembina1', Role::Pembina);
            $pembina2 = $this->buatUser('Siti Rahma', 'pembina2', Role::Pembina);

            // 2. Ekskul. pembina1 membina dua ekskul (sesuai aturan brief).
            $pramuka = $this->buatEkskul('PRM', 'Pramuka', $pembina1);
            $basket = $this->buatEkskul('BSK', 'Basket', $pembina1);
            $pmr = $this->buatEkskul('PMR', 'Palang Merah Remaja', $pembina2);

            // 3. Pengurus dibuat setelah ekskul ada (FK users.extracurricular_id).
            $this->buatUser('Dewi Lestari', 'pengurus_pramuka', Role::Pengurus, $pramuka->id);

            // 4. Siswa + riwayat kelas.
            $dataSiswa = [
                ['1234567801', 'Ahmad Fauzi', 'L', '7A'],
                ['1234567802', 'Bunga Citra', 'P', '7A'],
                ['1234567803', 'Cahyo Nugroho', 'L', '7B'],
                ['1234567804', 'Dinda Ayu', 'P', '8A'],
                ['1234567805', 'Eko Prasetyo', 'L', '8A'],
                ['1234567806', 'Fitri Handayani', 'P', '8B'],
            ];

            $siswa = [];
            foreach ($dataSiswa as [$nisn, $nama, $jk, $kelas]) {
                $student = Student::updateOrCreate(
                    ['nisn' => $nisn],
                    ['nama_siswa' => $nama, 'jenis_kelamin' => $jk, 'status_aktif' => 'aktif'],
                );

                StudentClassHistory::updateOrCreate(
                    ['student_id' => $student->id, 'academic_year_id' => $periode->id],
                    ['kelas' => $kelas],
                );

                $siswa[] = $student;
            }

            // 5. Keanggotaan. Siswa pertama ikut Pramuka DAN Basket.
            $this->daftarkan($periode, $pramuka, array_slice($siswa, 0, 6));
            $this->daftarkan($periode, $basket, array_slice($siswa, 0, 3));
            $this->daftarkan($periode, $pmr, array_slice($siswa, 3, 2));
        });
    }

    private function buatUser(string $nama, string $username, Role $role, ?int $ekskulId = null): User
    {
        return User::updateOrCreate(
            ['username' => $username],
            [
                'nama' => $nama,
                'password' => 'password123',
                'role' => $role,
                'extracurricular_id' => $ekskulId,
                'status_akun' => StatusAkun::Aktif,
            ],
        );
    }

    private function buatEkskul(string $kode, string $nama, User $pembina): Extracurricular
    {
        return Extracurricular::updateOrCreate(
            ['kode_ekskul' => $kode],
            ['nama_ekskul' => $nama, 'pembina_id' => $pembina->id],
        );
    }

    /** @param  Student[]  $daftarSiswa */
    private function daftarkan(AcademicYear $periode, Extracurricular $ekskul, array $daftarSiswa): void
    {
        foreach ($daftarSiswa as $student) {
            ExtracurricularMembership::updateOrCreate(
                [
                    'academic_year_id' => $periode->id,
                    'extracurricular_id' => $ekskul->id,
                    'student_id' => $student->id,
                ],
                ['status_keanggotaan' => 'aktif'],
            );
        }
    }
}
