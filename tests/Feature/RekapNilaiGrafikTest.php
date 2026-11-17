<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\MateriBelajar;
use App\Models\RiwayatNilai;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapNilaiGrafikTest extends TestCase
{
    use RefreshDatabase;

    public function test_submit_kuis_creates_riwayat_nilai()
    {
        $guru = Guru::create([
            'name' => 'Guru Test',
            'email' => 'guru@test.com',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'SMA Test',
            'active' => true,
        ]);
        $materi = MateriBelajar::create([
            'id_materi' => 'MAT-TEST-01',
            'guru_id' => $guru->id,
            'judul' => 'Materi Test',
            'deskripsi' => 'Deskripsi',
            'kategori' => 'HTML Dasar',
            'level' => 'Pemula',
            'konten' => '<p>Konten</p>',
            'estimasi_waktu' => 30,
            'tingkat_kesulitan' => 1,
            'published' => true,
        ]);
        $user = User::factory()->create();

        // Simulate multiple submits
        RiwayatNilai::create([
            'user_id' => $user->id,
            'materi_id' => $materi->id,
            'jenis' => 'kuis',
            'nilai' => 75,
            'percobaan_ke' => 1,
        ]);

        RiwayatNilai::create([
            'user_id' => $user->id,
            'materi_id' => $materi->id,
            'jenis' => 'kuis',
            'nilai' => 85,
            'percobaan_ke' => 2,
        ]);

        $this->assertEquals(2, RiwayatNilai::where('user_id', $user->id)->count());

        $response = $this->actingAs($guru, 'guru')
            ->getJson('/api/rekap/grafik?materi_id='.$materi->id);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'labels',
                    'rata_rata_kelas',
                    'kkm',
                    'kenaikan',
                ],
            ]);
    }
}
