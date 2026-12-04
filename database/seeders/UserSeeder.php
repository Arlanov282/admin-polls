<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // пароль хешируется кастом 'hashed' в модели User
        User::create(['login' => 'admin', 'name' => 'Администратор', 'password' => 'toor', 'role' => User::ROLE_ADMIN]);
        // служебный пользователь для действий планировщика; пароль случайный, вход запрещён
        User::create(['login' => 'system', 'name' => 'system', 'password' => Str::random(40), 'role' => User::ROLE_SYSTEM]);
        User::create(['login' => 'analyst', 'name' => 'Аналитик', 'password' => 'an@lyst-2026', 'role' => User::ROLE_ANALYST]);
    }
}
