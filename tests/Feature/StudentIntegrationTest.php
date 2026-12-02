<?php

namespace Tests\Feature;

use App\Models\Attachment;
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
use Illuminate\Support\Facades\Storage;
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

    public function test_completed_learning_progress_does_not_mark_an_unattempted_quiz_complete(): void
    {
        $student = Student::create([
            'name' => 'Siswa Belum Kuis',
            'email' => 'belum-kuis@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        ProgressBelajar::create([
            'user_id' => $student->id,
            'user_type' => Student::class,
            'materi_id' => $this->materi->id,
            'nilai_kuis' => 0,
            'status' => 'selesai',
            'status_selesai' => true,
            'persentase_selesai' => 100,
        ]);

        $token = $student->createApiToken('test');
        $response = $this->getJson('/api/kuis/daftar', [
            'Authorization' => 'Bearer ' . $token,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.0.progres', null);

        $this->getJson('/api/kuis/rekap', [
            'Authorization' => 'Bearer ' . $token,
        ])->assertOk()
            ->assertJsonPath('data.tuntas_kuis', 0)
            ->assertJsonPath('data.skor_rerata', 0);
    }

    public function test_zero_score_attempt_is_not_marked_as_passing(): void
    {
        $student = Student::create([
            'name' => 'Siswa Nilai Nol',
            'email' => 'nilai-nol@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        ProgressBelajar::create([
            'user_id' => $student->id,
            'user_type' => Student::class,
            'materi_id' => $this->materi->id,
            'nilai_kuis' => 0,
            'status' => 'selesai',
            'status_selesai' => true,
        ]);
        RiwayatNilai::create([
            'user_id' => $student->id,
            'user_type' => Student::class,
            'materi_id' => $this->materi->id,
            'kuis_settings_id' => $this->kuisSettings->id,
            'total_soal' => 1,
            'jenis' => 'kuis',
            'nilai' => 0,
            'percobaan_ke' => 1,
        ]);

        $response = $this->getJson('/api/kuis/daftar', [
            'Authorization' => 'Bearer ' . $student->createApiToken('test'),
        ]);

        $response->assertOk()
            ->assertJsonPath('data.0.progres.selesai', false)
            ->assertJsonPath('data.0.progres.nilai_kuis', 0)
            ->assertJsonPath('data.0.progres.total_percobaan', 1);

        $this->getJson('/api/kuis/rekap', [
            'Authorization' => 'Bearer ' . $student->createApiToken('test'),
        ])->assertOk()
            ->assertJsonPath('data.tuntas_kuis', 1)
            ->assertJsonPath('data.skor_rerata', 0);

        $this->getJson('/api/student/auth/progres-belajar', [
            'Authorization' => 'Bearer ' . $student->createApiToken('test'),
        ])->assertOk()
            ->assertJsonPath('data.kuis_selesai', 1)
            ->assertJsonPath('data.nilai_rerata_kuis', 0);
    }

    public function test_quiz_list_uses_the_first_score_for_the_active_quiz_version(): void
    {
        $student = Student::create([
            'name' => 'Siswa Perbaikan',
            'email' => 'perbaikan@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        foreach ([0, 85] as $index => $score) {
            RiwayatNilai::create([
                'user_id' => $student->id,
                'user_type' => Student::class,
                'materi_id' => $this->materi->id,
                'kuis_settings_id' => $this->kuisSettings->id,
                'total_soal' => 1,
                'jenis' => 'kuis',
                'nilai' => $score,
                'percobaan_ke' => $index + 1,
            ]);
        }

        $response = $this->getJson('/api/kuis/daftar', [
            'Authorization' => 'Bearer ' . $student->createApiToken('test'),
        ]);

        $response->assertOk()
            ->assertJsonPath('data.0.progres.selesai', false)
            ->assertJsonPath('data.0.progres.nilai_kuis', 0)
            ->assertJsonPath('data.0.progres.total_percobaan', 2);

        $this->getJson('/api/kuis/rekap', [
            'Authorization' => 'Bearer ' . $student->createApiToken('test'),
        ])->assertOk()
            ->assertJsonPath('data.tuntas_kuis', 1)
            ->assertJsonPath('data.skor_rerata', 0);

        $this->getJson('/api/student/auth/progres-belajar', [
            'Authorization' => 'Bearer ' . $student->createApiToken('test'),
        ])->assertOk()
            ->assertJsonPath('data.kuis_selesai', 1)
            ->assertJsonPath('data.nilai_rerata_kuis', 0);
    }

    public function test_new_quiz_does_not_inherit_attempts_from_another_quiz_for_same_materi(): void
    {
        $student = Student::create([
            'name' => 'Siswa Kuis Baru',
            'email' => 'kuis-baru@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        RiwayatNilai::create([
            'user_id' => $student->id,
            'user_type' => Student::class,
            'materi_id' => $this->materi->id,
            'kuis_settings_id' => $this->kuisSettings->id,
            'total_soal' => 1,
            'jenis' => 'kuis',
            'nilai' => 90,
            'percobaan_ke' => 1,
        ]);

        $newQuiz = KuisSettings::create([
            'guru_id' => $this->guru->id,
            'materi_id' => $this->materi->id,
            'nama_kuis' => 'Kuis Baru',
            'id_kuis' => 'KS-HTML-02',
            'kkm' => 70,
            'status' => 'published',
            'published_at' => now(),
        ]);

        $token = $student->createApiToken('test');
        $listResponse = $this->getJson('/api/kuis/daftar', [
            'Authorization' => 'Bearer ' . $token,
        ]);
        $listResponse->assertOk();
        $quizList = collect($listResponse->json('data'));
        $this->assertNull($quizList->firstWhere('id', $newQuiz->id)['progres']);

        $this->getJson('/api/kuis/rekap', [
            'Authorization' => 'Bearer ' . $token,
        ])->assertOk()
            ->assertJsonPath('data.tuntas_kuis', 1)
            ->assertJsonPath('data.total_kuis', 2)
            ->assertJsonPath('data.skor_rerata', 90);

        $this->getJson('/api/student/auth/progres-belajar', [
            'Authorization' => 'Bearer ' . $token,
        ])->assertOk()
            ->assertJsonPath('data.kuis_selesai', 1)
            ->assertJsonPath('data.total_kuis', 2)
            ->assertJsonPath('data.nilai_rerata_kuis', 90);
    }

    public function test_adding_quiz_questions_reduces_old_progress_and_requires_a_new_attempt(): void
    {
        $student = Student::create([
            'name' => 'Siswa Kuis Diperbarui',
            'email' => 'kuis-diperbarui@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);
        RiwayatNilai::create([
            'user_id' => $student->id,
            'user_type' => Student::class,
            'materi_id' => $this->materi->id,
            'kuis_settings_id' => $this->kuisSettings->id,
            'total_soal' => 1,
            'jenis' => 'kuis',
            'nilai' => 100,
            'percobaan_ke' => 1,
        ]);

        $token = $student->createApiToken('test');
        $this->getJson('/api/kuis/daftar', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()
            ->assertJsonPath('data.0.progres.selesai', true);

        $this->actingAs($this->guru, 'guru')
            ->postJson(route('api.kuis.unpublish', $this->kuisSettings))
            ->assertOk();

        $this->actingAs($this->guru, 'guru')
            ->postJson(route('api.kuis.store'), [
                'kuis_settings_id' => $this->kuisSettings->id,
                'pertanyaan' => 'Soal tambahan?',
                'tipe' => 'pilihan_ganda',
                'opsi_jawaban' => ['A', 'B'],
                'kunci_jawaban' => ['A'],
                'poin' => 100,
            ])
            ->assertCreated();

        $this->actingAs($this->guru, 'guru')
            ->postJson(route('api.kuis.publish', $this->kuisSettings))
            ->assertOk();

        $this->getJson('/api/kuis/daftar', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()
            ->assertJsonPath('data.0.total_soal', 2)
            ->assertJsonPath('data.0.progres.selesai', false)
            ->assertJsonPath('data.0.progres.nilai_kuis', 50)
            ->assertJsonPath('data.0.progres.progres_persen', 50)
            ->assertJsonPath('data.0.progres.total_percobaan', 1);

        $this->getJson('/api/kuis/rekap', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()
            ->assertJsonPath('data.tuntas_kuis', 0)
            ->assertJsonPath('data.skor_rerata', 0);

        $this->getJson('/api/student/auth/progres-belajar', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk()
            ->assertJsonPath('data.kuis_selesai', 0)
            ->assertJsonPath('data.nilai_rerata_kuis', 0);
    }

    public function test_quiz_summary_teacher_filter_excludes_lab_admin_without_deleting_account(): void
    {
        $teacherWithoutContent = Guru::create([
            'name' => 'Guru Baru Tanpa Materi',
            'email' => 'guru-baru-rekap@debugtik.test',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'SMAN 1 DebugTIK',
            'active' => true,
        ]);
        $admin = Guru::create([
            'name' => 'Super Admin Utama',
            'email' => 'admin-filter@debugtik.test',
            'password' => 'password123',
            'role' => 'lab_admin',
            'sekolah' => 'SMAN 1 DebugTIK',
            'active' => true,
        ]);
        $materi = MateriBelajar::create([
            'id_materi' => 'MAT-ADMIN-FILTER',
            'guru_id' => $admin->id,
            'judul' => 'Materi Admin',
            'deskripsi' => 'Deskripsi',
            'kategori' => 'HTML Dasar',
            'konten' => '<p>Konten</p>',
            'estimasi_waktu' => 30,
            'tingkat_kesulitan' => 1,
            'published' => true,
        ]);
        KuisSettings::create([
            'guru_id' => $admin->id,
            'materi_id' => $materi->id,
            'nama_kuis' => 'Kuis Admin',
            'id_kuis' => 'KS-ADMIN-FILTER',
            'kkm' => 70,
            'status' => 'published',
        ]);
        $student = Student::create([
            'name' => 'Siswa Rekap Guru',
            'email' => 'rekap-guru@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        $response = $this->getJson('/api/kuis/rekap', [
            'Authorization' => 'Bearer ' . $student->createApiToken('test'),
        ]);

        $response->assertOk();
        $teacherNames = array_column($response->json('data.guru_list'), 'name');
        sort($teacherNames);
        $expectedTeacherNames = [$this->guru->name, $teacherWithoutContent->name];
        sort($expectedTeacherNames);
        $this->assertSame(
            $expectedTeacherNames,
            $teacherNames
        );
        $this->assertDatabaseHas('gurus', [
            'id' => $admin->id,
            'name' => 'Super Admin Utama',
            'role' => 'lab_admin',
        ]);
    }

    public function test_quiz_endpoints_prefer_quiz_id_when_it_overlaps_another_materi_id(): void
    {
        $otherMateri = MateriBelajar::create([
            'id_materi' => 'MAT-TEST-002',
            'guru_id' => $this->guru->id,
            'judul' => 'Materi Kedua',
            'deskripsi' => 'Deskripsi',
            'kategori' => 'HTML Dasar',
            'konten' => '<p>Konten</p>',
            'estimasi_waktu' => 30,
            'tingkat_kesulitan' => 1,
            'published' => true,
        ]);
        $this->kuisSettings->update(['materi_id' => $otherMateri->id]);

        $newQuiz = KuisSettings::create([
            'guru_id' => $this->guru->id,
            'materi_id' => $this->materi->id,
            'nama_kuis' => 'Kuis Identitas',
            'id_kuis' => 'KS-HTML-ID',
            'kkm' => 70,
            'status' => 'published',
            'published_at' => now(),
        ]);
        $student = Student::create([
            'name' => 'Siswa Identitas Kuis',
            'email' => 'identitas-kuis@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        $this->getJson("/api/kuis/{$newQuiz->id}", [
            'Authorization' => 'Bearer ' . $student->createApiToken('test'),
        ])->assertOk()
            ->assertJsonPath('data.settings_id', $newQuiz->id)
            ->assertJsonPath('data.id_kuis', 'KS-HTML-ID');
    }

    public function test_quiz_api_includes_the_configured_question_time_limit(): void
    {
        $this->soal->update(['waktu' => 45]);

        $student = Student::create([
            'name' => 'Siswa Timer',
            'email' => 'timer@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        $response = $this->getJson("/api/kuis/{$this->materi->id}", [
            'Authorization' => 'Bearer ' . $student->createApiToken('test'),
        ]);

        $response->assertOk()
            ->assertJsonPath('data.soal.0.waktu', 45);
    }

    public function test_quiz_api_includes_shuffle_settings_for_mobile_attempts(): void
    {
        $this->kuisSettings->update([
            'acak_soal' => true,
            'acak_jawaban' => false,
        ]);
        $student = Student::create([
            'name' => 'Siswa Acak',
            'email' => 'acak@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        $response = $this->getJson("/api/kuis/{$this->materi->id}", [
            'Authorization' => 'Bearer ' . $student->createApiToken('test'),
        ]);

        $response->assertOk()
            ->assertJsonPath('data.acak_soal', true)
            ->assertJsonPath('data.acak_jawaban', false);
    }

    public function test_leaderboard_defaults_to_twenty_entries_and_can_return_everyone(): void
    {
        for ($index = 0; $index < 21; $index++) {
            $student = Student::create([
                'name' => "Peringkat {$index}",
                'email' => "leaderboard-{$index}@debugtik.test",
                'password' => 'password123',
                'active' => true,
            ]);

            ProgressBelajar::create([
                'user_id' => $student->id,
                'user_type' => Student::class,
                'materi_id' => $this->materi->id,
                'nilai_kuis' => 100 - $index,
                'status' => 'selesai',
            ]);
        }

        $viewer = Student::create([
            'name' => 'Siswa Pembuka Leaderboard',
            'email' => 'leaderboard-viewer@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);
        $headers = [
            'Authorization' => 'Bearer '.$viewer->createApiToken('test'),
        ];

        $this->getJson('/api/student/auth/leaderboard', $headers)
            ->assertOk()
            ->assertJsonCount(20, 'data.leaderboard');

        $this->getJson('/api/student/auth/leaderboard?all=1', $headers)
            ->assertOk()
            ->assertJsonCount(21, 'data.leaderboard')
            ->assertJsonPath('data.leaderboard.20.rank', 21);
    }

    public function test_quiz_submit_accepts_a_blank_answer_when_a_question_times_out(): void
    {
        $student = Student::create([
            'name' => 'Siswa Waktu Habis',
            'email' => 'waktu-habis@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        $response = $this->postJson("/api/kuis/{$this->materi->id}/submit", [
            'jawaban' => [
                [
                    'id_soal' => $this->soal->id,
                    'jawaban' => [''],
                ],
            ],
        ], [
            'Authorization' => 'Bearer ' . $student->createApiToken('test'),
        ]);

        $response->assertOk()
            ->assertJsonPath('data.nilai_akhir', 0)
            ->assertJsonPath('data.hasil_per_soal', []);

        $this->assertDatabaseHas('riwayat_nilai', [
            'user_id' => $student->id,
            'kuis_settings_id' => $this->kuisSettings->id,
            'total_soal' => 1,
        ]);
    }

    public function test_multiple_answer_requires_exactly_all_correct_options(): void
    {
        $this->kuisSettings->update(['tampilkan_pembahasan' => true]);
        $this->soal->update([
            'tipe' => 'multiple_answer',
            'opsi_jawaban' => ['Opsi A', 'Opsi B', 'Opsi C', 'Opsi D'],
            'kunci_jawaban' => ['Opsi B', 'Opsi D'],
        ]);
        $student = Student::create([
            'name' => 'Siswa Multiple Answer',
            'email' => 'multiple-answer@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);
        $token = $student->createApiToken('test');

        $this->getJson("/api/kuis/{$this->materi->id}", [
            'Authorization' => "Bearer {$token}",
        ])->assertOk()
            ->assertJsonMissingPath('data.soal.0.correct_index')
            ->assertJsonMissingPath('data.soal.0.correct_indices')
            ->assertJsonMissingPath('data.soal.0.penjelasan')
            ->assertJsonPath('data.feedback_langsung', false)
            ->assertJsonPath('data.tampilkan_pembahasan', true);

        foreach ([
            [['Opsi B'], false],
            [['Opsi B', 'Opsi D', 'Opsi A'], false],
            [['Opsi B', 'Opsi D'], true],
        ] as [$answers, $expectedCorrect]) {
            $response = $this->postJson("/api/kuis/{$this->materi->id}/submit", [
                'jawaban' => [
                    [
                        'id_soal' => $this->soal->id,
                        'jawaban' => $answers,
                    ],
                ],
            ], [
                'Authorization' => "Bearer {$token}",
            ]);

            $response->assertOk()
                ->assertJsonPath('data.nilai_percobaan', $expectedCorrect ? 100 : 0)
                ->assertJsonPath('data.nilai_akhir', 0)
                ->assertJsonPath('data.hasil_per_soal.0.benar', false);
        }
    }

    public function test_teacher_controls_immediate_feedback_for_quiz_answers(): void
    {
        $student = Student::create([
            'name' => 'Siswa Feedback',
            'email' => 'feedback@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);
        $headers = ['Authorization' => 'Bearer '.$student->createApiToken('test')];
        $payload = [
            'id_soal' => $this->soal->id,
            'jawaban' => ['<p>'],
        ];

        $this->postJson("/api/kuis/{$this->materi->id}/feedback", $payload, $headers)
            ->assertStatus(403);

        $this->kuisSettings->update(['feedback_langsung' => true]);
        $this->postJson("/api/kuis/{$this->materi->id}/feedback", $payload, $headers)
            ->assertOk()
            ->assertJsonPath('data.benar', true)
            ->assertJsonPath('data.kunci_jawaban', ['<p>']);

        $this->postJson("/api/kuis/{$this->materi->id}/feedback", [
            'id_soal' => $this->soal->id,
            'jawaban' => ['<h1>'],
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.benar', false)
            ->assertJsonPath('data.kunci_jawaban', ['<p>']);
    }

    public function test_first_quiz_attempt_remains_official_after_retries(): void
    {
        $this->kuisSettings->update(['tampilkan_pembahasan' => true]);
        $student = Student::create([
            'name' => 'Siswa Nilai Pertama',
            'email' => 'nilai-pertama@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);
        $headers = ['Authorization' => 'Bearer '.$student->createApiToken('test')];

        $first = $this->postJson("/api/kuis/{$this->materi->id}/submit", [
            'jawaban' => [
                ['id_soal' => $this->soal->id, 'jawaban' => ['<h1>']],
            ],
        ], $headers);
        $first->assertOk()
            ->assertJsonPath('data.nilai_akhir', 0)
            ->assertJsonPath('data.percobaan_ke', 1)
            ->assertJsonPath('data.hasil_per_soal.0.jawaban_siswa.0', '<h1>')
            ->assertJsonPath('data.hasil_per_soal.0.kunci_jawaban.0', '<p>');

        $retry = $this->postJson("/api/kuis/{$this->materi->id}/submit", [
            'jawaban' => [
                ['id_soal' => $this->soal->id, 'jawaban' => ['<p>']],
            ],
        ], $headers);
        $retry->assertOk()
            ->assertJsonPath('data.nilai_percobaan', 100)
            ->assertJsonPath('data.nilai_akhir', 0)
            ->assertJsonPath('data.percobaan_ke', 2)
            ->assertJsonPath('data.hasil_per_soal.0.benar', false)
            ->assertJsonPath('data.hasil_per_soal.0.jawaban_siswa.0', '<h1>');

        $this->assertDatabaseHas('riwayat_nilai', [
            'user_id' => $student->id,
            'user_type' => Student::class,
            'kuis_settings_id' => $this->kuisSettings->id,
            'percobaan_ke' => 1,
            'nilai' => 0,
        ]);
        $this->assertDatabaseHas('riwayat_nilai', [
            'user_id' => $student->id,
            'user_type' => Student::class,
            'kuis_settings_id' => $this->kuisSettings->id,
            'percobaan_ke' => 2,
            'nilai' => 100,
        ]);
        $this->assertDatabaseHas('progress_belajar', [
            'user_id' => $student->id,
            'user_type' => Student::class,
            'materi_id' => $this->materi->id,
            'nilai_kuis' => 0,
        ]);

        $this->getJson('/api/kuis/daftar', $headers)
            ->assertOk()
            ->assertJsonPath('data.0.progres.nilai_kuis', 0)
            ->assertJsonPath('data.0.progres.total_percobaan', 2);
        $this->getJson("/api/kuis/{$this->materi->id}/review", $headers)
            ->assertOk()
            ->assertJsonPath('data.nilai_akhir', 0)
            ->assertJsonPath('data.percobaan_ke', 1)
            ->assertJsonPath('data.hasil_per_soal.0.jawaban_siswa.0', '<h1>')
            ->assertJsonPath('data.hasil_per_soal.0.kunci_jawaban.0', '<p>');
        $otherStudent = Student::create([
            'name' => 'Siswa Lain',
            'email' => 'siswa-lain-review@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);
        $this->getJson("/api/kuis/{$this->materi->id}/review", [
            'Authorization' => 'Bearer '.$otherStudent->createApiToken('test'),
        ])->assertNotFound();
        $this->getJson('/api/kuis/rekap', $headers)
            ->assertOk()
            ->assertJsonPath('data.skor_rerata', 0);
        $this->getJson('/api/student/auth/progres-belajar', $headers)
            ->assertOk()
            ->assertJsonPath('data.nilai_rerata_kuis', 0);
    }

    public function test_multiple_answer_count_and_images_are_available_in_attempt_review(): void
    {
        Storage::fake('public');
        $this->kuisSettings->update(['tampilkan_pembahasan' => true]);
        $this->soal->update([
            'tipe' => 'multiple_answer',
            'opsi_jawaban' => [null, 'Pilihan B', 'Pilihan C'],
            'kunci_jawaban' => ['A', 'C'],
            'poin' => 10,
        ]);

        $questionPath = 'attachments/soal/'.$this->soal->id.'/question.png';
        $optionPath = 'attachments/soal/'.$this->soal->id.'/opsi-a-code.png';
        Storage::disk('public')->put($questionPath, 'question image');
        Storage::disk('public')->put($optionPath, 'option image');

        $questionImage = Attachment::create([
            'attachable_type' => KuisTik::class,
            'attachable_id' => $this->soal->id,
            'nama_file' => 'question.png',
            'path' => $questionPath,
            'mime_type' => 'image/png',
            'ukuran' => 12,
            'disk' => 'public',
        ]);
        $optionImage = Attachment::create([
            'attachable_type' => KuisTik::class,
            'attachable_id' => $this->soal->id,
            'nama_file' => 'opsi-A-code.png',
            'path' => $optionPath,
            'mime_type' => 'image/png',
            'ukuran' => 12,
            'disk' => 'public',
        ]);

        $student = Student::create([
            'name' => 'Siswa Review Gambar',
            'email' => 'review-gambar@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);
        $headers = ['Authorization' => 'Bearer '.$student->createApiToken('test')];

        $this->getJson("/api/kuis/{$this->materi->id}", $headers)
            ->assertOk()
            ->assertJsonPath('data.soal.0.jumlah_jawaban_benar', 2)
            ->assertJsonPath('data.soal.0.gambar_pertanyaan.0', '/api/kuis/gambar/'.$questionImage->id)
            ->assertJsonPath('data.soal.0.opsi.0.gambar', '/api/kuis/gambar/'.$optionImage->id);

        $this->postJson("/api/kuis/{$this->materi->id}/submit", [
            'jawaban' => [
                ['id_soal' => $this->soal->id, 'jawaban' => ['A', 'C']],
            ],
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.hasil_per_soal.0.jumlah_jawaban_benar', 2)
            ->assertJsonPath('data.hasil_per_soal.0.opsi.0', 'A')
            ->assertJsonPath('data.hasil_per_soal.0.gambar_pertanyaan.0', '/api/kuis/gambar/'.$questionImage->id)
            ->assertJsonPath('data.hasil_per_soal.0.gambar_opsi.0', '/api/kuis/gambar/'.$optionImage->id);

        $attempt = RiwayatNilai::where('user_id', $student->id)
            ->where('kuis_settings_id', $this->kuisSettings->id)
            ->firstOrFail();
        $details = $attempt->jawaban_detail;
        unset(
            $details[0]['gambar_pertanyaan'],
            $details[0]['gambar_opsi'],
            $details[0]['jumlah_jawaban_benar']
        );
        $attempt->update(['jawaban_detail' => $details]);

        $this->getJson("/api/kuis/{$this->materi->id}/review", $headers)
            ->assertOk()
            ->assertJsonPath('data.hasil_per_soal.0.jumlah_jawaban_benar', 2)
            ->assertJsonPath('data.hasil_per_soal.0.gambar_pertanyaan.0', '/api/kuis/gambar/'.$questionImage->id)
            ->assertJsonPath('data.hasil_per_soal.0.gambar_opsi.0', '/api/kuis/gambar/'.$optionImage->id);
    }

    public function test_image_only_answer_option_is_scored_correctly(): void
    {
        Storage::fake('public');
        $this->kuisSettings->update(['tampilkan_pembahasan' => true]);
        $this->soal->update([
            'tipe' => 'multiple_answer',
            'opsi_jawaban' => ['Pilihan A', 'Pilihan B'],
            'kunci_jawaban' => ['C'],
            'poin' => 100,
        ]);

        $optionPath = 'attachments/soal/'.$this->soal->id.'/opsi-c-answer.png';
        Storage::disk('public')->put($optionPath, 'image answer');
        $optionImage = Attachment::create([
            'attachable_type' => KuisTik::class,
            'attachable_id' => $this->soal->id,
            'nama_file' => 'opsi-C-answer.png',
            'path' => $optionPath,
            'mime_type' => 'image/png',
            'ukuran' => 12,
            'disk' => 'public',
        ]);

        $student = Student::create([
            'name' => 'Siswa Pilihan Gambar',
            'email' => 'pilihan-gambar@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);
        $headers = ['Authorization' => 'Bearer '.$student->createApiToken('test')];

        $this->getJson("/api/kuis/{$this->materi->id}", $headers)
            ->assertOk()
            ->assertJsonPath('data.soal.0.jumlah_jawaban_benar', 1)
            ->assertJsonPath(
                'data.soal.0.opsi.2.gambar',
                '/api/kuis/gambar/'.$optionImage->id
            );

        $this->postJson("/api/kuis/{$this->materi->id}/submit", [
            'jawaban' => [
                ['id_soal' => $this->soal->id, 'jawaban' => ['C']],
            ],
        ], $headers)
            ->assertOk()
            ->assertJsonPath('data.nilai_percobaan', 100)
            ->assertJsonPath('data.hasil_per_soal.0.benar', true);
    }

    public function test_quiz_review_is_blocked_when_teacher_has_disabled_it(): void
    {
        $student = Student::create([
            'name' => 'Siswa Preview Nonaktif',
            'email' => 'preview-nonaktif@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);
        $headers = ['Authorization' => 'Bearer '.$student->createApiToken('test')];

        $this->postJson("/api/kuis/{$this->materi->id}/submit", [
            'jawaban' => [
                ['id_soal' => $this->soal->id, 'jawaban' => ['<h1>']],
            ],
        ], $headers)->assertOk();

        $this->getJson("/api/kuis/{$this->materi->id}/review", $headers)
            ->assertStatus(403)
            ->assertJsonPath('success', false);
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
            'kuis_settings_id' => $this->kuisSettings->id,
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

        $this->getJson('/api/kuis/rekap', [
            'Authorization' => "Bearer {$token}",
        ])->assertOk()
            ->assertJsonPath('data.tuntas_kuis', 1)
            ->assertJsonPath('data.skor_rerata', 100);

        $this->getJson('/api/student/auth/progres-belajar', [
            'Authorization' => "Bearer {$token}",
        ])->assertOk()
            ->assertJsonPath('data.kuis_selesai', 1)
            ->assertJsonPath('data.nilai_rerata_kuis', 100);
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
        $this->assertEquals($this->guru->name, $studentMateri['guru']['name']);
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
