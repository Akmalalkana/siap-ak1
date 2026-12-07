<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Kabupaten;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::query()->count() === 0) {
            User::create([
                'nama' => 'Administrator SIAP-AK1',
                'jabatan' => 'Administrator Sistem',
                'status' => UserRole::Admin,
                'username' => 'admin',
                'password' => Hash::make('admin123'),
            ]);
        }

        if (Kabupaten::query()->count() === 0) {
            Kabupaten::create([
                'nama' => 'Kotabaru',
                'ket' => 'Kabupaten Kotabaru',
            ]);
        }
    }
}
