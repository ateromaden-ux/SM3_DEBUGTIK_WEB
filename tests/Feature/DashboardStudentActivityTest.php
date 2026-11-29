<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\Guru;
use App\Models\MateriBelajar;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentDirectoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardStudentActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_online_count_includes_recent_active_student_accounts_only_once(): void
    {
        $student = $this->createStudent('recent');
        $this->createToken($student, now());
        $this->createToken($student, now()->subMinutes(4));

        $user = User::create([
            'name' => 'Siswa User',
            'email' => 'siswa-user@example.test',
            'password' => 'password123',
            'role' => 'siswa',
            'active' => true,
        ]);
        $this->createToken($user, now()->subMinutes(4));

        $staleStudent = $this->createStudent('stale');
        $this->createToken($staleStudent, now()->subMinutes(6));

        $inactiveStudent = $this->createStudent('inactive', false);
        $this->createToken($inactiveStudent, now());

        $guru = $this->createGuru();
        $this->createToken($guru, now());

        $this->assertSame(2, app(StudentDirectoryService::class)->onlineCount());
    }

    public function test_material_list_has_a_visible_preview_action_and_online_metric(): void
    {
        $guru = $this->createGuru();
        MateriBelajar::create([
            'id_materi' => 'MOD-PREVIEW-001',
            'guru_id' => $guru->id,
            'judul' => 'Materi yang dapat dilihat',
            'deskripsi' => 'Ringkasan materi untuk pratinjau.',
            'kategori' => 'HTML Dasar',
            'konten' => '<p>Isi materi</p>',
            'published' => true,
        ]);
        $student = $this->createStudent('dashboard');
        $this->createToken($student, now());

        $this->actingAs($guru, 'guru')
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Aktivitas Siswa')
            ->assertSee('Online')
            ->assertSee('>1</span>', false)
            ->assertSee('Lihat')
            ->assertSee('Lihat Semua Materi')
            ->assertSee('href="'.route('dashboard', ['tab' => 'kelola-materi']).'"', false)
            ->assertSee('Pratinjau Materi')
            ->assertSee('Ringkasan materi untuk pratinjau.');
    }

    private function createStudent(string $suffix, bool $active = true): Student
    {
        return Student::create([
            'name' => 'Siswa '.$suffix,
            'email' => "siswa-{$suffix}@example.test",
            'password' => 'password123',
            'active' => $active,
        ]);
    }

    private function createGuru(): Guru
    {
        return Guru::create([
            'name' => 'Guru Uji',
            'email' => 'guru-'.uniqid().'@example.test',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'Sekolah Uji',
            'active' => true,
        ]);
    }

    private function createToken($account, $lastUsedAt): void
    {
        $account->apiTokens()->create([
            'name' => 'dashboard-test',
            'token' => hash('sha256', ApiToken::generate()),
            'abilities' => ['*'],
            'last_used_at' => $lastUsedAt,
        ]);
    }
}
