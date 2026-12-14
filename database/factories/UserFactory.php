<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Enums\StatusAkun;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => Role::Pembina,
            'status_akun' => StatusAkun::Aktif,
            'remember_token' => Str::random(10),
        ];
    }
}
