<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Password di-hash otomatis oleh cast 'hashed' pada model User.
        // WAJIB diganti setelah login pertama di server sungguhan.
        User::updateOrCreate(
            ['username' => 'admin'],
            [
                'nama' => 'Administrator',
                'password' => 'admin12345',
                'role' => Role::Admin,
                'status_akun' => StatusAkun::Aktif,
            ],
        );
    }
}
