<?php

namespace Tests\Feature;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAuthTest extends TestCase
{
    use RefreshDatabase;

    // ─── Register ─────────────────────────────────────────────────────────────

    public function test_student_can_register(): void
    {
        $response = $this->postJson('/api/student/auth/register', [
            'name'                  => 'Maden Siswa',
            'email'                 => 'maden@gmail.com',
            'password'              => 'maden123',
            'password_confirmation' => 'maden123',
            'kelas'                 => 'INFORMATIKA XII-7',
        ]);

        $response->assertStatus(201)
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure([
                     'success', 'message',
                     'data' => ['user' => ['id', 'name', 'email', 'kelas', 'active']],
                 ]);

        $this->assertDatabaseHas('students', ['email' => 'maden@gmail.com']);
    }

    public function test_register_fails_with_duplicate_email(): void
    {
        Student::factory()->create(['email' => 'maden@gmail.com']);

        $response = $this->postJson('/api/student/auth/register', [
            'name'                  => 'Maden Lain',
            'email'                 => 'maden@gmail.com',
            'password'              => 'maden123',
            'password_confirmation' => 'maden123',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email']);
    }

    public function test_register_fails_with_mismatched_password(): void
    {
        $response = $this->postJson('/api/student/auth/register', [
            'name'                  => 'Maden Siswa',
            'email'                 => 'maden@gmail.com',
            'password'              => 'maden123',
            'password_confirmation' => 'salah456',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['password']);
    }

    // ─── Login ────────────────────────────────────────────────────────────────

    public function test_student_can_login(): void
    {
        Student::create([
            'name'     => 'Maden Siswa',
            'email'    => 'maden@gmail.com',
            'password' => 'maden123',
            'kelas'    => 'XII-7',
            'active'   => true,
        ]);

        $response = $this->postJson('/api/student/auth/login', [
            'email'    => 'maden@gmail.com',
            'password' => 'maden123',
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure([
                     'success', 'message',
                     'data' => ['token', 'type', 'user'],
                 ]);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        Student::create([
            'name'     => 'Maden Siswa',
            'email'    => 'maden@gmail.com',
            'password' => 'maden123',
            'active'   => true,
        ]);

        $response = $this->postJson('/api/student/auth/login', [
            'email'    => 'maden@gmail.com',
            'password' => 'wrongpass',
        ]);

        $response->assertStatus(401)
                 ->assertJsonPath('success', false);
    }

    public function test_inactive_student_cannot_login(): void
    {
        Student::create([
            'name'     => 'Nonaktif Siswa',
            'email'    => 'nonaktif@gmail.com',
            'password' => 'password123',
            'active'   => false,
        ]);

        $response = $this->postJson('/api/student/auth/login', [
            'email'    => 'nonaktif@gmail.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(403)
                 ->assertJsonPath('success', false);
    }

    // ─── Me ───────────────────────────────────────────────────────────────────

    public function test_student_can_get_profile_with_token(): void
    {
        $student = Student::create([
            'name'     => 'Maden Siswa',
            'email'    => 'maden@gmail.com',
            'password' => 'maden123',
            'active'   => true,
        ]);

        $token = $student->createApiToken('test');

        $response = $this->getJson('/api/student/auth/me', [
            'Authorization' => "Bearer {$token}",
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonPath('role', 'siswa');
    }

    public function test_me_fails_without_token(): void
    {
        $response = $this->getJson('/api/student/auth/me');
        $response->assertStatus(401);
    }
}

