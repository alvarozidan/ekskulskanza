<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\AcademicYear;
use App\Models\EkskulAttendance;
use App\Models\EkskulSession;
use App\Models\Extracurricular;
use App\Models\ExtracurricularMembership;
use App\Models\Student;
use App\Models\StudentClassHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $periode = AcademicYear::active()->firstOrFail();

            // 1. Buat pembina.
            $pembina = [
                $this->buatUser('Budi Santoso', 'pembina1', Role::Pembina),
                $this->buatUser('Siti Rahma', 'pembina2', Role::Pembina),
                $this->buatUser('Agus Setiawan', 'pembina3', Role::Pembina),
                $this->buatUser('Rina Kartika', 'pembina4', Role::Pembina),
            ];

            // 2. Buat ekstrakurikuler.
            $dataEkskul = [
                ['PRM', 'Pramuka', 0],
                ['BSK', 'Basket', 0],
                ['PMR', 'Palang Merah Remaja', 1],
                ['FTB', 'Futsal', 1],
                ['VOL', 'Voli', 2],
                ['KIR', 'Karya Ilmiah Remaja', 3],
            ];

            $ekskulList = [];

            foreach ($dataEkskul as [$kode, $nama, $indexPembina]) {
                $ekskulList[] = $this->buatEkskul(
                    $kode,
                    $nama,
                    $pembina[$indexPembina]
                );
            }

            // 3. Buat pengurus, satu untuk setiap ekstrakurikuler.
            $pengurus = [];

            foreach ($ekskulList as $index => $ekskul) {
                $nama = [
                    'Dewi Lestari',
                    'Rizky Pratama',
                    'Nadia Putri',
                    'Fajar Ramadhan',
                    'Intan Permata',
                    'Reza Saputra',
                ][$index];

                $username = $index === 0
                    ? 'pengurus_pramuka'
                    : 'pengurus_' . strtolower($ekskul->kode_ekskul);

                $pengurus[] = $this->buatUser(
                    $nama,
                    $username,
                    Role::Pengurus,
                    $ekskul->id
                );
            }

            // 4. Bersihkan sesi dan keanggotaan demo sebelumnya.
            $ekskulIds = collect($ekskulList)->pluck('id');

            EkskulSession::whereIn('extracurricular_id', $ekskulIds)
                ->delete();

            ExtracurricularMembership::whereIn('extracurricular_id', $ekskulIds)
                ->delete();

            // 5. Buat 60 siswa beserta riwayat kelas.
            $namaDepan = [
                'Ahmad',
                'Bunga',
                'Cahyo',
                'Dinda',
                'Eko',
                'Fitri',
                'Galih',
                'Hana',
                'Irfan',
                'Jihan',
            ];

            $namaBelakang = [
                'Pratama',
                'Putri',
                'Nugroho',
                'Lestari',
                'Saputra',
                'Rahmawati',
            ];

            $kelasList = ['7A', '7B', '8A', '8B', '9A', '9B'];

            $siswa = [];

            for ($i = 1; $i <= 60; $i++) {
                $nama = $namaDepan[($i - 1) % count($namaDepan)]
                    . ' '
                    . $namaBelakang[intdiv($i - 1, 10)];

                $student = Student::updateOrCreate(
                    ['nisn' => '12345678' . str_pad($i, 2, '0', STR_PAD_LEFT)],
                    [
                        'nama_siswa' => $nama,
                        'jenis_kelamin' => $i % 2 === 0 ? 'P' : 'L',
                        'status_aktif' => 'aktif',
                    ]
                );

                StudentClassHistory::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'academic_year_id' => $periode->id,
                    ],
                    [
                        'kelas' => $kelasList[intdiv($i - 1, 10)],
                    ]
                );

                $siswa[] = $student;
            }

            // 6. Daftarkan 15 siswa pada setiap ekstrakurikuler.
            $membershipList = [];

            foreach ($ekskulList as $index => $ekskul) {
                $anggota = array_slice($siswa, $index * 9, 15);

                foreach ($anggota as $student) {
                    $membershipList[$ekskul->id][] =
                        ExtracurricularMembership::updateOrCreate(
                            [
                                'academic_year_id' => $periode->id,
                                'extracurricular_id' => $ekskul->id,
                                'student_id' => $student->id,
                            ],
                            [
                                'status_keanggotaan' => 'aktif',
                            ]
                        );
                }
            }

            // 7. Buat 12 pertemuan per ekskul, Juli-Desember 2026.
            foreach ($ekskulList as $index => $ekskul) {
                $nomorSesi = 0;

                for ($bulan = 7; $bulan <= 12; $bulan++) {
                    foreach ([7, 21] as $tanggal) {
                        $nomorSesi++;

                        $session = EkskulSession::updateOrCreate(
                            [
                                'academic_year_id' => $periode->id,
                                'extracurricular_id' => $ekskul->id,
                                'tanggal' => Carbon::create(
                                    2026,
                                    $bulan,
                                    $tanggal
                                )->toDateString(),
                                'sesi_ke' => $nomorSesi,
                            ],
                            [
                                'materi_kegiatan' =>
                                'Pertemuan ' . $nomorSesi
                                    . ' - Kegiatan ' . $ekskul->nama_ekskul,
                                'created_by' => $pengurus[$index]->id,
                            ]
                        );

                        // 8. Buat presensi setiap anggota.
                        foreach ($membershipList[$ekskul->id] as $memberIndex => $membership) {
                            $angka = ($memberIndex + $nomorSesi + $index) % 20;

                            $status = match (true) {
                                $angka === 0 => 'A',
                                $angka <= 2 => 'S',
                                $angka <= 4 => 'I',
                                default => 'H',
                            };

                            EkskulAttendance::updateOrCreate(
                                [
                                    'session_id' => $session->id,
                                    'membership_id' => $membership->id,
                                ],
                                [
                                    'status' => $status,
                                    'catatan' => match ($status) {
                                        'S' => 'Sakit',
                                        'I' => 'Izin',
                                        'A' => 'Tanpa keterangan',
                                        default => null,
                                    },
                                ]
                            );
                        }
                    }
                }
            }
        });
    }

    private function buatUser(
        string $nama,
        string $username,
        Role $role,
        ?int $ekskulId = null
    ): User {
        return User::updateOrCreate(
            ['username' => $username],
            [
                'nama' => $nama,
                'password' => 'password123',
                'role' => $role,
                'extracurricular_id' => $ekskulId,
                'status_akun' => StatusAkun::Aktif,
            ]
        );
    }

    private function buatEkskul(
        string $kode,
        string $nama,
        User $pembina
    ): Extracurricular {
        return Extracurricular::updateOrCreate(
            ['kode_ekskul' => $kode],
            [
                'nama_ekskul' => $nama,
                'pembina_id' => $pembina->id,
            ]
        );
    }
}
