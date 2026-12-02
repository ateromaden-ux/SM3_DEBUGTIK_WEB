<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\MateriBelajar;
use App\Models\ProgresBaca;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReadingProgressTest extends TestCase
{
    use RefreshDatabase;

    public function test_reading_progress_never_moves_back_and_completed_status_is_sticky(): void
    {
        $guru = Guru::create([
            'name' => 'Guru Pembaca',
            'email' => 'guru-pembaca@example.test',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'Sekolah Uji',
            'active' => true,
        ]);
        $materi = MateriBelajar::create([
            'id_materi' => 'MOD-READ-01',
            'guru_id' => $guru->id,
            'judul' => 'Materi Membaca',
            'deskripsi' => 'Materi untuk pengujian progres.',
            'kategori' => 'HTML Dasar',
            'konten' => '<p>Materi</p>',
            'published' => true,
        ]);
        $attachment = $materi->attachments()->create([
            'nama_file' => 'materi.pdf',
            'path' => 'attachments/materi/materi.pdf',
            'mime_type' => 'application/pdf',
            'ukuran' => 100,
            'disk' => 'public',
            'boleh_unduh' => true,
        ]);
        $student = Student::create([
            'name' => 'Siswa Pembaca',
            'email' => 'siswa-pembaca@example.test',
            'password' => 'password123',
            'active' => true,
        ]);
        $headers = ['Authorization' => 'Bearer '.$student->createApiToken('test')];
        $endpoint = "/api/materi/{$materi->id}/pdf/{$attachment->id}/progres";

        $this->putJson($endpoint, [
            'halaman_terakhir' => 7,
            'total_halaman' => 10,
        ], $headers)->assertOk()
            ->assertJsonPath('data.halaman_terakhir', 7)
            ->assertJsonPath('data.selesai', false);

        $this->putJson($endpoint, [
            'halaman_terakhir' => 3,
            'total_halaman' => 10,
        ], $headers)->assertOk()
            ->assertJsonPath('data.halaman_terakhir', 7)
            ->assertJsonPath('data.selesai', false);

        $this->putJson($endpoint, [
            'halaman_terakhir' => 10,
            'total_halaman' => 10,
        ], $headers)->assertOk()
            ->assertJsonPath('data.halaman_terakhir', 10)
            ->assertJsonPath('data.selesai', true);

        $this->putJson($endpoint, [
            'halaman_terakhir' => 2,
            'total_halaman' => 10,
        ], $headers)->assertOk()
            ->assertJsonPath('data.halaman_terakhir', 10)
            ->assertJsonPath('data.selesai', true);

        $this->assertDatabaseHas('progres_baca', [
            'user_id' => $student->id,
            'user_type' => Student::class,
            'attachment_id' => $attachment->id,
            'halaman_terakhir' => 10,
            'total_halaman' => 10,
            'selesai' => true,
        ]);
        $this->assertSame(1, ProgresBaca::count());
    }
}
