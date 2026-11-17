<?php

namespace Database\Factories;

use App\Models\MateriBelajar;
use App\Models\RiwayatNilai;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class RiwayatNilaiFactory extends Factory
{
    protected $model = RiwayatNilai::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'materi_id' => MateriBelajar::factory(),
            'jenis' => 'kuis',
            'nilai' => $this->faker->numberBetween(50, 100),
            'percobaan_ke' => 1,
        ];
    }
}
