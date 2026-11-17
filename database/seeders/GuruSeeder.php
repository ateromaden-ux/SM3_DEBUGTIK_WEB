<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class GuruSeeder extends Seeder
{
    public function run(): void
    {
        // Buat data guru dummy
        $gurus = [
            [
                'name' => 'Ibu Siti Nurhaliza',
                'email' => 'siti.nurhaliza@sekolah.sch.id',
                'password' => Hash::make('password123'),
                'role' => 'teacher',
                'sekolah' => 'SMA Negeri 1 Jakarta',
                'active' => true,
            ],
            [
                'name' => 'Pak Bambang Irawan',
                'email' => 'bambang.irawan@sekolah.sch.id',
                'password' => Hash::make('password123'),
                'role' => 'teacher',
                'sekolah' => 'SMA Negeri 1 Jakarta',
                'active' => true,
            ],
            [
                'name' => 'Pak Admin Lab',
                'email' => 'admin.lab@sekolah.sch.id',
                'password' => Hash::make('password123'),
                'role' => 'lab_admin',
                'sekolah' => 'SMA Negeri 1 Jakarta',
                'active' => true,
            ],
        ];

        foreach ($gurus as $guruData) {
            Guru::create($guruData);
        }

        // Buat users dummy untuk siswa
        $users = [
            [
                'name' => 'Raden Arya Pratama',
                'email' => 'raden.arya@belajar.id',
                'password' => Hash::make('password123'),
                'role' => 'siswa',
            ],
            [
                'name' => 'Sinta Dewi Lestari',
                'email' => 'sinta.dewi@belajar.id',
                'password' => Hash::make('password123'),
                'role' => 'siswa',
            ],
            [
                'name' => 'Doni Wijaya',
                'email' => 'doni.wijaya@belajar.id',
                'password' => Hash::make('password123'),
                'role' => 'siswa',
            ],
        ];

        foreach ($users as $userData) {
            User::create($userData);
        }
    }
}
