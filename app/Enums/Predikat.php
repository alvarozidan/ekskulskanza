<?php

namespace App\Enums;

enum Predikat: string
{
    case A = 'A';
    case B = 'B';
    case C = 'C';
    case D = 'D';

    // Ubah teks di sini jika sekolah memakai istilah lain.
    public function label(): string
    {
        return match ($this) {
            self::A => 'Sangat Baik',
            self::B => 'Baik',
            self::C => 'Cukup',
            self::D => 'Kurang',
        };
    }
}
