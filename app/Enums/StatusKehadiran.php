<?php

namespace App\Enums;

enum StatusKehadiran: string
{
    case Hadir = 'H';
    case Sakit = 'S';
    case Izin = 'I';
    case Alpa = 'A';

    public function label(): string
    {
        return match ($this) {
            self::Hadir => 'Hadir',
            self::Sakit => 'Sakit',
            self::Izin => 'Izin',
            self::Alpa => 'Alpa',
        };
    }
}
