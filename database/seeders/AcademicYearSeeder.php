<?php

namespace Database\Seeders;

use App\Enums\Semester;
use App\Models\AcademicYear;
use Illuminate\Database\Seeder;

class AcademicYearSeeder extends Seeder
{
    public function run(): void
    {
        // Periode lama: sudah dikunci (untuk menguji aturan penguncian nanti).
        AcademicYear::updateOrCreate(
            ['tahun_ajaran' => '2025/2026', 'semester' => Semester::Genap->value],
            ['is_active' => false, 'is_locked' => true],
        );

        // Periode berjalan: satu-satunya yang aktif.
        AcademicYear::updateOrCreate(
            ['tahun_ajaran' => '2026/2027', 'semester' => Semester::Ganjil->value],
            ['is_active' => true, 'is_locked' => false],
        );
    }
}
