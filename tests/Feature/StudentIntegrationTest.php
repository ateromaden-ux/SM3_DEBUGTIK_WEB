<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\KuisSettings;
use App\Models\KuisTik;
use App\Models\LabPraktik;
use App\Models\MateriBelajar;
use App\Models\ProgressBelajar;
use App\Models\RiwayatNilai;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Guru $guru;
    protected MateriBelajar $materi;
    protected KuisSettings $kuisSettings;
    protected KuisTik $soal;
    protected LabPraktik $lab;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = Guru::create([
            'nip' => '198501012010011001',
            'name' => 'Budi Santoso',
            'email' => 'budi@sekolah.sch.id',
            'password' => Hash::make('password123'),
            'role' => 'teacher',
            'sekolah' => 'SMAN 1 DebugTIK',
            'active' => true,
        ]);

        $this->materi = MateriBelajar::create([
            'id_materi' => 'MAT-TEST-001',
            'guru_id' => $this->guru->id,
            'judul' => 'HTML Dasar untuk Pemula',
            'deskripsi' => 'Pengenalan tag dasar HTML',
            'kategori' => 'HTML Dasar',
            'level' => 'Pemula',
            'konten' => '<p>Konten HTML</p>',
            'estimasi_waktu' => 30,
            'tingkat_kesulitan' => 1,
            'published' => true,
        ]);

        $this->kuisSettings = KuisSettings::create([
            'id_kuis' => 'KS-HTML-01',
            'guru_id' => $this->guru->id,
            'materi_id' => $this->materi->id,
            'nama_kuis' => 'Kuis HTML Dasar',
            'kkm' => 70,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->soal = KuisTik::create([
            'materi_id' => $this->materi->id,
            'kuis_settings_id' => $this->kuisSettings->id,
            'id_soal' => 'SOAL-01',
            'pertanyaan' => 'Tag untuk membuat paragraf adalah?',
            'tipe' => 'pilihan_ganda',
            'opsi_jawaban' => ['<p>', '<h1>', '<a>', '<div>'],
            'kunci_jawaban' => ['<p>'],
            'poin' => 100,
            'urutan' => 1,
        ]);

        $this->lab = LabPraktik::create([
            'materi_id' => $this->materi->id,
            'id_lab' => 'LAB-HTML-01',
            'deskripsi_kasus' => 'Perbaiki tag heading',
            'kode_soal_awal' => '<h2>Judul</h2>',
            'solusi_fix' => '<h1>Judul</h1>',
            'tingkat_kesulitan' => 'mudah',
            'poin_max' => 100,
        ]);
    }

    public function test_student_login_and_auth_me(): void
    {
        $student = Student::create([
            'name' => 'Siswa Test',
            'email' => 'siswa@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        // Test login
        $loginRes = $this->postJson('/api/student/auth/login', [
            'email' => 'siswa@debugtik.test',
            'password' => 'password123',
        ]);

        $loginRes->assertStatus(200)
            ->assertJsonPath('success', true);

        $token = $loginRes->json('data.token');

        // Test /api/student/auth/me
        $meRes = $this->getJson('/api/student/auth/me', [
            'Authorization' => "Bearer {$token}",
        ]);

        $meRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.email', 'siswa@debugtik.test');

        // Test fallback /api/auth/me juga mengenali Student
        $fallbackMe = $this->getJson('/api/auth/me', [
            'Authorization' => "Bearer {$token}",
        ]);

        $fallbackMe->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('role', 'siswa')
            ->assertJsonPath('data.email', 'siswa@debugtik.test');
    }

    public function test_student_change_password(): void
    {
        $student = Student::create([
            'name' => 'Siswa Ganti Sandi',
            'email' => 'gantisandi@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        $token = $student->createApiToken('test');

        // Password lama salah
        $wrongRes = $this->putJson('/api/student/auth/password', [
            'current_password' => 'salah123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ], ['Authorization' => "Bearer {$token}"]);

        $wrongRes->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Password lama salah.');

        // Sukses ganti password
        $successRes = $this->putJson('/api/student/auth/password', [
            'current_password' => 'password123',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ], ['Authorization' => "Bearer {$token}"]);

        $successRes->assertStatus(200)
            ->assertJsonPath('success', true);

        // Verifikasi password baru bisa dipakai login
        $this->assertTrue(Hash::check('newpassword123', $student->fresh()->password));
    }

    public function test_student_submit_kuis_saves_riwayat_and_progress_with_correct_user_type(): void
    {
        $student = Student::create([
            'name' => 'Siswa Kuis',
            'email' => 'kuis@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        $token = $student->createApiToken('test');

        $res = $this->postJson("/api/kuis/{$this->materi->id}/submit", [
            'jawaban' => [
                [
                    'id_soal' => $this->soal->id,
                    'jawaban' => ['<p>'],
                ],
            ],
        ], ['Authorization' => "Bearer {$token}"]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nilai_akhir', 100)
            ->assertJsonPath('data.lulus', true);

        // Cek riwayat_nilai
        $this->assertDatabaseHas('riwayat_nilai', [
            'user_id' => $student->id,
            'user_type' => Student::class,
            'materi_id' => $this->materi->id,
            'jenis' => 'kuis',
            'nilai' => 100,
        ]);

        // Cek progress_belajar
        $this->assertDatabaseHas('progress_belajar', [
            'user_id' => $student->id,
            'user_type' => Student::class,
            'materi_id' => $this->materi->id,
            'nilai_kuis' => 100,
            'status' => 'selesai',
        ]);
    }

    public function test_student_submit_lab_does_not_throw_500_and_saves_progress(): void
    {
        $student = Student::create([
            'name' => 'Siswa Lab',
            'email' => 'lab@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        $token = $student->createApiToken('test');

        $res = $this->postJson("/api/lab/{$this->materi->id}/submit", [
            'kode' => '<h1>Judul</h1>',
        ], ['Authorization' => "Bearer {$token}"]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_correct', true)
            ->assertJsonPath('data.poin_dapat', 100);

        $this->assertDatabaseHas('progress_belajar', [
            'user_id' => $student->id,
            'user_type' => Student::class,
            'materi_id' => $this->materi->id,
            'status_lab' => 'selesai',
            'nilai_lab' => 100,
        ]);
    }

    public function test_student_and_user_with_same_id_do_not_leak_progress(): void
    {
        // Buat User dengan ID = 1
        $user = User::create([
            'id' => 1,
            'name' => 'User Web Satu',
            'email' => 'user1@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        // Buat Student dengan ID = 1
        $student = Student::create([
            'id' => 1,
            'name' => 'Student Mobile Satu',
            'email' => 'student1@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        // Student mengerjakan kuis nilai 100
        ProgressBelajar::create([
            'user_id' => $student->id,
            'user_type' => Student::class,
            'materi_id' => $this->materi->id,
            'nilai_kuis' => 100,
            'persentase_selesai' => 100,
            'status' => 'selesai',
        ]);

        // User web mengerjakan kuis nilai 50
        ProgressBelajar::create([
            'user_id' => $user->id,
            'user_type' => User::class,
            'materi_id' => $this->materi->id,
            'nilai_kuis' => 50,
            'persentase_selesai' => 50,
            'status' => 'sedang_belajar',
        ]);

        $studentToken = $student->createApiToken('student-token');
        $userToken = $user->createApiToken('user-token');

        // Request materi oleh Student harus dapat nilai 100
        $resStudent = $this->getJson('/api/materi', [
            'Authorization' => "Bearer {$studentToken}",
        ]);

        $resStudent->assertStatus(200);
        $studentMateri = collect($resStudent->json('data'))->firstWhere('id', $this->materi->id);
        $this->assertEquals(100, $studentMateri['progres']['nilai_kuis']);
        $this->assertEquals(100, $studentMateri['progres']['persentase_selesai']);

        // Request materi oleh User harus dapat nilai 50
        $resUser = $this->getJson('/api/materi', [
            'Authorization' => "Bearer {$userToken}",
        ]);

        $resUser->assertStatus(200);
        $userMateri = collect($resUser->json('data'))->firstWhere('id', $this->materi->id);
        $this->assertEquals(50, $userMateri['progres']['nilai_kuis']);
        $this->assertEquals(50, $userMateri['progres']['persentase_selesai']);
    }
}
