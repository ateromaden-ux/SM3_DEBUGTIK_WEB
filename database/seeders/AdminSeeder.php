<?php

namespace Database\Seeders;

use App\Models\Guru;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // Super Admin (untuk /admin/login)
        \App\Models\SuperAdmin::updateOrCreate(
            ['username' => 'admin'],
            ['password' => Hash::make('admin123')]
        );

        // Admin utama (Guru role lab_admin)
        Guru::create([
            'name' => 'Super Admin Utama',
            'email' => 'admin@sekolah.sch.id',
            'password' => Hash::make('Admin123!'),
            'role' => 'lab_admin',
            'sekolah' => 'SMA Negeri 1 Jakarta',
            'active' => true,
        ]);
    }
}
