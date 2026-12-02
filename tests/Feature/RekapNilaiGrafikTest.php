<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\KuisSettings;
use App\Models\MateriBelajar;
use App\Models\RiwayatNilai;
use App\Models\Student;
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
            'konten' => '<p>Konten</p>',
            'estimasi_waktu' => 30,
            'tingkat_kesulitan' => 1,
            'published' => true,
        ]);
        $user = User::factory()->create();

        // Simulate multiple submits
        RiwayatNilai::create([
            'user_id' => $user->id,
            'user_type' => User::class,
            'materi_id' => $materi->id,
            'jenis' => 'kuis',
            'nilai' => 75,
            'percobaan_ke' => 1,
        ]);

        RiwayatNilai::create([
            'user_id' => $user->id,
            'user_type' => User::class,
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
                    'jumlah_siswa',
                    'jumlah_siswa_per_minggu',
                    'siswa_list',
                ],
            ]);
    }

    public function test_selected_quiz_graph_uses_typed_students_and_only_that_quiz_scores(): void
    {
        $guru = Guru::create([
            'name' => 'Guru Grafik',
            'email' => 'guru-grafik@test.com',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'SMA Test',
            'active' => true,
        ]);
        $materi = MateriBelajar::create([
            'id_materi' => 'MAT-GRAFIK-01',
            'guru_id' => $guru->id,
            'judul' => 'Materi Grafik',
            'deskripsi' => 'Deskripsi',
            'kategori' => 'HTML Dasar',
            'konten' => '<p>Konten</p>',
            'estimasi_waktu' => 30,
            'tingkat_kesulitan' => 1,
            'published' => true,
        ]);
        $selectedQuiz = KuisSettings::create([
            'guru_id' => $guru->id,
            'materi_id' => $materi->id,
            'nama_kuis' => 'Kuis Terpilih',
            'id_kuis' => 'GRAFIK-01',
            'kkm' => 60,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $otherQuiz = KuisSettings::create([
            'guru_id' => $guru->id,
            'materi_id' => $materi->id,
            'nama_kuis' => 'Kuis Lain',
            'id_kuis' => 'GRAFIK-02',
            'kkm' => 90,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $student = Student::create([
            'name' => 'Siswa Baru',
            'email' => 'student-grafik@test.com',
            'password' => 'password123',
            'active' => true,
        ]);
        $user = User::factory()->create([
            'role' => 'siswa',
            'active' => true,
        ]);
        $studentWithoutScore = Student::create([
            'name' => 'Belum Mengerjakan',
            'email' => 'student-empty@test.com',
            'password' => 'password123',
            'active' => true,
        ]);

        foreach ([60, 80] as $attempt => $score) {
            RiwayatNilai::create([
                'user_id' => $student->id,
                'user_type' => Student::class,
                'materi_id' => $materi->id,
                'kuis_settings_id' => $selectedQuiz->id,
                'total_soal' => 1,
                'jenis' => 'kuis',
                'nilai' => $score,
                'percobaan_ke' => $attempt + 1,
            ]);
        }
        RiwayatNilai::create([
            'user_id' => $user->id,
            'user_type' => User::class,
            'materi_id' => $materi->id,
            'kuis_settings_id' => $selectedQuiz->id,
            'total_soal' => 1,
            'jenis' => 'kuis',
            'nilai' => 70,
            'percobaan_ke' => 1,
        ]);
        RiwayatNilai::create([
            'user_id' => $student->id,
            'user_type' => Student::class,
            'materi_id' => $materi->id,
            'kuis_settings_id' => $otherQuiz->id,
            'total_soal' => 1,
            'jenis' => 'kuis',
            'nilai' => 100,
            'percobaan_ke' => 1,
        ]);

        $response = $this->actingAs($guru, 'guru')
            ->getJson('/api/rekap/grafik?kuis_id='.$selectedQuiz->id)
            ->assertOk();

        $data = $response->json('data');
        $weekIndex = min(3, (int) floor((now()->day - 1) / 7));
        $students = collect($data['siswa_list'])->keyBy('user_key');

        $this->assertSame(3, $data['jumlah_siswa']);
        $this->assertSame(2, $data['jumlah_siswa_per_minggu'][$weekIndex]);
        $this->assertEquals(65, $data['rata_rata_kelas'][$weekIndex]);
        $this->assertSame(60, $students[Student::class.':'.$student->id]['scores'][$weekIndex]);
        $this->assertSame(70, $students[User::class.':'.$user->id]['scores'][$weekIndex]);
        $this->assertNull($students[Student::class.':'.$studentWithoutScore->id]['scores'][$weekIndex]);
        $this->assertSame(60, $data['kkm']);
    }

    public function test_dashboard_student_count_includes_active_accounts_from_both_student_tables(): void
    {
        $guru = Guru::create([
            'name' => 'Guru Metrik',
            'email' => 'guru-metrik@test.com',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'SMA Test',
            'active' => true,
        ]);
        Student::create([
            'name' => 'Siswa Tabel Student',
            'email' => 'student-count@test.com',
            'password' => 'password123',
            'active' => true,
        ]);
        User::factory()->create([
            'role' => 'siswa',
            'active' => true,
        ]);

        $this->actingAs($guru, 'guru')
            ->getJson('/api/kelola-materi/metrics')
            ->assertOk()
            ->assertJsonPath('data.total_siswa', 2);

        $this->get('/dashboard')
            ->assertOk()
            ->assertViewHas('totalSiswa', 2)
            ->assertSee('Terdaftar');
    }

    public function test_dashboard_shows_saved_quiz_attempts_for_the_current_teacher(): void
    {
        $guru = Guru::create([
            'name' => 'Guru Percobaan',
            'email' => 'guru-percobaan@test.com',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'SMA Test',
            'active' => true,
        ]);
        $otherGuru = Guru::create([
            'name' => 'Guru Lain',
            'email' => 'guru-lain@test.com',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'SMA Test',
            'active' => true,
        ]);
        $materi = MateriBelajar::create([
            'id_materi' => 'MAT-PERCOBAAN-01',
            'guru_id' => $guru->id,
            'judul' => 'Materi Percobaan',
            'deskripsi' => 'Deskripsi',
            'kategori' => 'HTML Dasar',
            'konten' => '<p>Konten</p>',
            'estimasi_waktu' => 30,
            'tingkat_kesulitan' => 1,
            'published' => true,
        ]);
        $quiz = KuisSettings::create([
            'guru_id' => $guru->id,
            'materi_id' => $materi->id,
            'nama_kuis' => 'Kuis Percobaan',
            'id_kuis' => 'PERCOBAAN-01',
            'kkm' => 60,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $otherQuiz = KuisSettings::create([
            'guru_id' => $otherGuru->id,
            'materi_id' => $materi->id,
            'nama_kuis' => 'Kuis Guru Lain',
            'id_kuis' => 'PERCOBAAN-02',
            'kkm' => 60,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $student = User::factory()->create(['role' => 'siswa']);

        foreach ([70, 80] as $attempt => $score) {
            RiwayatNilai::create([
                'user_id' => $student->id,
                'user_type' => User::class,
                'materi_id' => $materi->id,
                'kuis_settings_id' => $quiz->id,
                'jenis' => 'kuis',
                'nilai' => $score,
                'percobaan_ke' => $attempt + 1,
            ]);
        }

        RiwayatNilai::create([
            'user_id' => $student->id,
            'user_type' => User::class,
            'materi_id' => $materi->id,
            'kuis_settings_id' => $otherQuiz->id,
            'jenis' => 'kuis',
            'nilai' => 90,
            'percobaan_ke' => 1,
        ]);

        $this->actingAs($guru, 'guru')
            ->get('/dashboard')
            ->assertOk()
            ->assertViewHas('metrics', fn (array $metrics) => $metrics['total_percobaan'] === 2)
            ->assertSee('Total Percobaan')
            ->assertSee('2 pengerjaan tersimpan');
    }
}
