<?php

namespace Database\Seeders;

use App\Models\MateriBelajar;
use App\Models\RiwayatNilai;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class RiwayatNilaiSeeder extends Seeder
{
    public function run(): void
    {
        // Pastikan ada beberapa siswa
        $siswaData = [
            ['name' => 'Siswa Test', 'email' => 'siswa@test.com', 'kelas' => 'X RPL 1'],
            ['name' => 'Ahmad Fauzi', 'email' => 'ahmad.fauzi@sekolah.sch.id', 'kelas' => 'X RPL 1'],
            ['name' => 'Budi Santoso', 'email' => 'budi.santoso@sekolah.sch.id', 'kelas' => 'X RPL 1'],
            ['name' => 'Citra Lestari', 'email' => 'citra.lestari@sekolah.sch.id', 'kelas' => 'X RPL 1'],
        ];

        $users = collect();
        foreach ($siswaData as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password123'),
                    'role' => 'siswa',
                    'kelas' => $data['kelas'],
                    'active' => true,
                ]
            );
            $users->push($user);
        }

        $materiList = MateriBelajar::all();
        if ($materiList->isEmpty()) {
            return;
        }

        foreach ($materiList as $materi) {
            foreach ($users as $user) {
                // Nilai berkembang naik per percobaan
                $nilai = rand(50, 68);
                for ($i = 1; $i <= 4; $i++) {
                    $nilai = min(100, max(30, $nilai + rand(5, 15)));

                    RiwayatNilai::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'materi_id' => $materi->id,
                            'jenis' => 'kuis',
                            'percobaan_ke' => $i,
                        ],
                        [
                            'nilai' => $nilai,
                        ]
                    );
                }
            }
        }
    }
}
