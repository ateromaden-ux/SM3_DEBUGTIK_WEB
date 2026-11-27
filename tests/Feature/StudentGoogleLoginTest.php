<?php

namespace Tests\Feature;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StudentGoogleLoginTest extends TestCase
{
    use RefreshDatabase;

    private const CLIENT_ID = '1089690190299-k5s28oh0v25vgeo1ekt4m63aecg059o7.apps.googleusercontent.com';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google.client_id' => self::CLIENT_ID]);
    }

    public function test_verified_google_account_can_login_to_an_existing_active_student(): void
    {
        $student = Student::create([
            'name' => 'Siswa Google',
            'email' => 'siswa@debugtik.test',
            'password' => 'password123',
            'active' => true,
        ]);

        $this->fakeGoogleToken([
            'email' => 'SISWA@debugtik.test',
            'email_verified' => 'true',
        ]);

        $response = $this->postJson('/api/student/auth/google', [
            'id_token' => 'valid-google-id-token',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.id', $student->id)
            ->assertJsonPath('data.user.email', 'siswa@debugtik.test')
            ->assertJsonPath('data.type', 'Bearer');

        $this->assertDatabaseHas('api_tokens', [
            'tokenable_type' => Student::class,
            'tokenable_id' => $student->id,
            'name' => 'student-google-login',
        ]);
    }

    public function test_google_login_does_not_create_unregistered_student_accounts(): void
    {
        $this->fakeGoogleToken(['email' => 'baru@debugtik.test']);

        $this->postJson('/api/student/auth/google', [
            'id_token' => 'valid-google-id-token',
        ])->assertForbidden()
            ->assertJsonPath('message', 'Email Google belum terdaftar sebagai akun siswa.');

        $this->assertDatabaseCount('students', 0);
        $this->assertDatabaseCount('api_tokens', 0);
    }

    public function test_google_login_rejects_unverified_emails_and_wrong_audiences(): void
    {
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::sequence()
                ->push($this->googleClaims(['email_verified' => 'false']))
                ->push($this->googleClaims(['aud' => 'other-client.apps.googleusercontent.com'])),
        ]);

        foreach (['unverified-id-token', 'wrong-audience-id-token'] as $idToken) {
            $this->postJson('/api/student/auth/google', [
                'id_token' => $idToken,
            ])->assertUnauthorized()
                ->assertJsonPath('message', 'Token Google tidak valid. Silakan coba lagi.');
        }
    }

    public function test_inactive_student_cannot_login_with_google(): void
    {
        Student::create([
            'name' => 'Siswa Nonaktif',
            'email' => 'nonaktif@debugtik.test',
            'password' => 'password123',
            'active' => false,
        ]);

        $this->fakeGoogleToken(['email' => 'nonaktif@debugtik.test']);

        $this->postJson('/api/student/auth/google', [
            'id_token' => 'valid-google-id-token',
        ])->assertForbidden()
            ->assertJsonPath('message', 'Akun Anda tidak aktif. Hubungi administrator.');

        $this->assertDatabaseCount('api_tokens', 0);
    }

    private function fakeGoogleToken(array $overrides = []): void
    {
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response(
                $this->googleClaims($overrides),
                200
            ),
        ]);
    }

    private function googleClaims(array $overrides = []): array
    {
        return array_merge([
            'aud' => self::CLIENT_ID,
            'iss' => 'https://accounts.google.com',
            'sub' => 'google-user-123',
            'email' => 'siswa@debugtik.test',
            'email_verified' => 'true',
            'exp' => (string) now()->addHour()->timestamp,
        ], $overrides);
    }
}
