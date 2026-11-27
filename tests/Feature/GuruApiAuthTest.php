<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\MateriBelajar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruApiAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_super_admin_created_teacher_accounts_can_login_and_use_api_token(): void
    {
        $gurus = collect([
            [
                'name' => 'Guru Pertama',
                'email' => 'guru.pertama@example.test',
                'nip' => '198501012010011001',
            ],
            [
                'name' => 'Guru Kedua',
                'email' => 'guru.kedua@example.test',
                'nip' => '198501012010011002',
            ],
        ])->map(fn (array $attributes) => Guru::create($attributes + [
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'Sekolah Uji',
            'active' => true,
        ]));

        MateriBelajar::create([
            'id_materi' => 'MAT-GURU-API-001',
            'guru_id' => $gurus->first()->id,
            'judul' => 'Materi Guru API',
            'deskripsi' => 'Materi untuk menguji token guru.',
            'kategori' => 'HTML Dasar',
            'level' => 'Pemula',
            'konten' => '<p>Materi uji</p>',
            'estimasi_waktu' => 30,
            'tingkat_kesulitan' => 1,
            'published' => true,
        ]);

        foreach ($gurus as $guru) {
            $response = $this->postJson('/api/guru/auth/login', [
                'email' => $guru->email,
                'password' => 'password123',
            ]);

            $response->assertOk()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.role', 'guru')
                ->assertJsonPath('data.user.email', $guru->email)
                ->assertJsonStructure(['data' => ['token', 'type']]);

            $token = $response->json('data.token');

            $this->getJson('/api/auth/me', [
                'Authorization' => "Bearer {$token}",
            ])->assertOk()
                ->assertJsonPath('role', 'guru')
                ->assertJsonPath('data.email', $guru->email);

            $this->getJson('/api/materi', [
                'Authorization' => "Bearer {$token}",
            ])->assertOk()
                ->assertJsonPath('total', 1)
                ->assertJsonPath('data.0.judul', 'Materi Guru API');
        }
    }

    public function test_teacher_login_rejects_wrong_password_and_inactive_accounts(): void
    {
        $guru = Guru::create([
            'name' => 'Guru Tidak Aktif',
            'email' => 'guru.nonaktif@example.test',
            'nip' => '198501012010011003',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'Sekolah Uji',
            'active' => false,
        ]);

        $this->postJson('/api/guru/auth/login', [
            'email' => $guru->email,
            'password' => 'password-salah',
        ])->assertUnauthorized()
            ->assertJsonPath('success', false);

        $this->postJson('/api/guru/auth/login', [
            'email' => $guru->email,
            'password' => 'password123',
        ])->assertForbidden()
            ->assertJsonPath('message', 'Akun guru tidak aktif.');
    }
}
