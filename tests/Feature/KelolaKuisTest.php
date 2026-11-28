<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Guru;
use App\Models\KuisSettings;
use App\Models\KuisTik;
use App\Models\MateriBelajar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KelolaKuisTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_counts_published_and_draft_quizzes_for_the_teacher(): void
    {
        $guru = $this->createGuru('dashboard');
        $otherTeacher = $this->createGuru('dashboard-other');

        KuisSettings::create([
            'guru_id' => $guru->id,
            'nama_kuis' => 'Kuis Aktif Standalone',
            'id_kuis' => 'KUIS-AKTIF',
            'kkm' => 70,
            'status' => 'published',
        ]);
        KuisSettings::create([
            'guru_id' => $guru->id,
            'nama_kuis' => 'Kuis Belum Dipublish',
            'id_kuis' => 'KUIS-DRAFT',
            'kkm' => 70,
            'status' => 'draft',
        ]);
        KuisSettings::create([
            'guru_id' => $otherTeacher->id,
            'nama_kuis' => 'Kuis Guru Lain',
            'id_kuis' => 'KUIS-LAIN',
            'kkm' => 70,
            'status' => 'published',
        ]);

        $this->actingAs($guru, 'guru')
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalPenugasan', 1)
            ->assertViewHas('metrics', fn (array $metrics) =>
                $metrics['total_kuis'] === 1
                && $metrics['total_kuis_draft'] === 1
            )
            ->assertSee('Kuis Belum Dipublish');
    }

    public function test_teacher_can_delete_quiz_with_its_questions_and_attachments(): void
    {
        Storage::fake('public');
        [$guru, $settings, $soal] = $this->createQuiz();
        $path = 'attachments/quiz-question.pdf';
        Storage::disk('public')->put($path, 'question attachment');
        Attachment::create([
            'attachable_type' => KuisTik::class,
            'attachable_id' => $soal->id,
            'nama_file' => 'quiz-question.pdf',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'ukuran' => 19,
            'disk' => 'public',
        ]);

        $this->actingAs($guru, 'guru')
            ->get(route('kelola-kuis'))
            ->assertOk()
            ->assertSee('Hapus')
            ->assertSee(route('kelola-kuis.destroy', $settings->id));

        $response = $this->delete(route('kelola-kuis.destroy', $settings->id));

        $response->assertRedirect(route('kelola-kuis'))
            ->assertSessionHas('success', 'Kuis dan soal terkait berhasil dihapus.');
        $this->assertDatabaseMissing('kuis_settings', ['id' => $settings->id]);
        $this->assertDatabaseMissing('kuis_tik', ['id' => $soal->id]);
        $this->assertDatabaseMissing('attachments', ['attachable_id' => $soal->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_teacher_cannot_delete_another_teachers_quiz(): void
    {
        $owner = $this->createGuru('owner');
        $otherTeacher = $this->createGuru('other');
        $materi = $this->createMateri($owner);
        $settings = KuisSettings::create([
            'guru_id' => $owner->id,
            'materi_id' => $materi->id,
            'nama_kuis' => 'Kuis Milik Guru',
            'id_kuis' => 'KUIS-OWNER',
            'kkm' => 70,
            'status' => 'draft',
        ]);

        $this->actingAs($otherTeacher, 'guru')
            ->delete(route('kelola-kuis.destroy', $settings->id))
            ->assertNotFound();

        $this->assertDatabaseHas('kuis_settings', ['id' => $settings->id]);
    }

    public function test_published_quiz_api_includes_question_and_option_images(): void
    {
        Storage::fake('public');
        [, $settings, $soal] = $this->createQuiz();
        $settings->update(['status' => 'published']);
        $soal->update(['opsi_jawaban' => ['gambar 1', 'gambar 2', 'gambar 5']]);

        $questionPath = 'attachments/soal/'.$soal->id.'/question.png';
        Storage::disk('public')->put($questionPath, 'question image');

        $attachments = [['question.png', $questionPath]];
        $optionAttachmentIds = [];
        $questionAttachmentId = null;
        foreach (['D', 'E'] as $letter) {
            $path = "attachments/soal/{$soal->id}/opsi-".strtolower($letter).'.png';
            Storage::disk('public')->put($path, "option {$letter}");
            $attachments[] = ["opsi-{$letter}-choice.png", $path];
        }

        foreach ($attachments as [$filename, $path]) {
            $attachment = Attachment::create([
                'attachable_type' => KuisTik::class,
                'attachable_id' => $soal->id,
                'nama_file' => $filename,
                'path' => $path,
                'mime_type' => 'image/png',
                'ukuran' => 12,
                'disk' => 'public',
            ]);
            if (str_starts_with($filename, 'opsi-')) {
                $optionAttachmentIds[$filename[5]] = $attachment->id;
            } else {
                $questionAttachmentId = $attachment->id;
            }
        }

        $this->withoutMiddleware()
            ->getJson(route('api.kuis.show', $settings->id_kuis))
            ->assertOk()
            ->assertJsonPath('data.soal.0.gambar_pertanyaan.0', '/api/kuis/gambar/'.$questionAttachmentId)
            ->assertJsonCount(5, 'data.soal.0.opsi')
            ->assertJsonPath('data.soal.0.opsi.3.gambar', '/api/kuis/gambar/'.$optionAttachmentIds['D'])
            ->assertJsonPath('data.soal.0.opsi.4.gambar', '/api/kuis/gambar/'.$optionAttachmentIds['E'])
            ->assertJsonPath('data.soal.0.opsi.4.teks', '');
    }

    public function test_published_quiz_image_endpoint_returns_cors_enabled_image(): void
    {
        Storage::fake('public');
        [, $settings, $soal] = $this->createQuiz();
        $settings->update(['status' => 'published']);
        $path = 'attachments/soal/'.$soal->id.'/question.png';
        Storage::disk('public')->put($path, 'question image');
        $attachment = Attachment::create([
            'attachable_type' => KuisTik::class,
            'attachable_id' => $soal->id,
            'nama_file' => 'question.png',
            'path' => $path,
            'mime_type' => 'image/png',
            'ukuran' => 14,
            'disk' => 'public',
        ]);

        $this->withHeader('Origin', 'http://localhost:5000')
            ->get(route('api.kuis.image', $attachment->id))
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertHeader('Content-Type', 'image/png');
    }

    private function createQuiz(): array
    {
        $guru = $this->createGuru('quiz');
        $materi = $this->createMateri($guru);
        $settings = KuisSettings::create([
            'guru_id' => $guru->id,
            'materi_id' => $materi->id,
            'nama_kuis' => 'Kuis untuk Dihapus',
            'id_kuis' => 'KUIS-DELETE',
            'kkm' => 70,
            'status' => 'draft',
        ]);
        $soal = KuisTik::create([
            'materi_id' => $materi->id,
            'kuis_settings_id' => $settings->id,
            'id_soal' => 'SOAL-DELETE',
            'pertanyaan' => 'Pertanyaan?',
            'tipe' => 'pilihan_ganda',
            'opsi_jawaban' => ['A', 'B'],
            'kunci_jawaban' => ['A'],
            'poin' => 100,
            'urutan' => 1,
        ]);

        return [$guru, $settings, $soal];
    }

    private function createGuru(string $suffix): Guru
    {
        return Guru::create([
            'name' => "Guru {$suffix}",
            'email' => "{$suffix}@example.test",
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'SMA Test',
            'active' => true,
        ]);
    }

    private function createMateri(Guru $guru): MateriBelajar
    {
        return MateriBelajar::create([
            'id_materi' => 'MAT-'.$guru->id,
            'guru_id' => $guru->id,
            'judul' => 'Materi Test '.$guru->id,
            'deskripsi' => 'Deskripsi',
            'kategori' => 'HTML Dasar',
            'level' => 'Pemula',
            'konten' => '<p>Konten</p>',
            'estimasi_waktu' => 30,
            'tingkat_kesulitan' => 1,
            'published' => true,
        ]);
    }
}
