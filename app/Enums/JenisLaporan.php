<?php

namespace App\Enums;

enum JenisLaporan: string
{
    case Absensi = 'absensi';
    case Nilai = 'nilai';
    case Pertemuan = 'pertemuan';

    public function label(): string
    {
        return match ($this) {
            self::Absensi => 'Rekap Absensi',
            self::Nilai => 'Rekap Nilai',
            self::Pertemuan => 'Jurnal Pertemuan',
        };
    }
}
