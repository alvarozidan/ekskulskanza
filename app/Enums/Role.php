<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Pembina = 'pembina';
    case Pengurus = 'pengurus';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Pembina => 'Pembina',
            self::Pengurus => 'Pengurus',
        };
    }

    /** Nama route dashboard untuk masing-masing role. */
    public function dashboardRoute(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Pembina => 'pembina.dashboard',
            self::Pengurus => 'pengurus.dashboard',
        };
    }
}
