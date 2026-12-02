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
        $this->assertFalse(Storage::disk('public')->exists($path));
    }

    public function test_teacher_can_enable_and_disable_quiz_shuffle_settings(): void
    {
        [$guru, $settings] = $this->createQuiz();

        $this->actingAs($guru, 'guru')
            ->postJson(route('api.kuis.settings'), [
                'settings_id' => $settings->id,
                'nama_kuis' => $settings->nama_kuis,
                'kkm' => $settings->kkm,
                'acak_soal' => true,
                'acak_jawaban' => true,
                'feedback_langsung' => true,
                'tampilkan_pembahasan' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.acak_soal', true)
            ->assertJsonPath('data.acak_jawaban', true)
            ->assertJsonPath('data.feedback_langsung', true)
            ->assertJsonPath('data.tampilkan_pembahasan', true);

        $this->actingAs($guru, 'guru')
            ->postJson(route('api.kuis.settings'), [
                'settings_id' => $settings->id,
                'nama_kuis' => $settings->nama_kuis,
                'kkm' => $settings->kkm,
                'acak_soal' => false,
                'acak_jawaban' => false,
                'feedback_langsung' => false,
                'tampilkan_pembahasan' => false,
            ])
            ->assertOk()
            ->assertJsonPath('data.acak_soal', false)
            ->assertJsonPath('data.acak_jawaban', false)
            ->assertJsonPath('data.feedback_langsung', false)
            ->assertJsonPath('data.tampilkan_pembahasan', false);

        $this->assertDatabaseHas('kuis_settings', [
            'id' => $settings->id,
            'acak_soal' => false,
            'acak_jawaban' => false,
            'feedback_langsung' => false,
            'tampilkan_pembahasan' => false,
        ]);
    }

    public function test_quiz_player_receives_saved_shuffle_settings(): void
    {
        [$guru, $settings] = $this->createQuiz();
        $settings->update(['acak_soal' => true, 'acak_jawaban' => true]);

        $this->actingAs($guru, 'guru')
            ->get(route('kuis.play', $settings->materi_id))
            ->assertOk()
            ->assertSee('kuisPlayer(', false)
            ->assertSee('true, true', false);
    }

    public function test_published_quiz_blocks_question_and_settings_mutations(): void
    {
        [$guru, $settings, $soal] = $this->createQuiz();
        $settings->update(['status' => 'published']);

        $this->actingAs($guru, 'guru')
            ->putJson(route('api.kuis.update', $soal), [
                'pertanyaan' => 'Pertanyaan baru',
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kuis sedang aktif. Tarik ke Draft sebelum mengubah soal.');

        $this->actingAs($guru, 'guru')
            ->deleteJson(route('api.kuis.destroy', $soal))
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kuis sedang aktif. Tarik ke Draft sebelum menghapus soal.');

        $this->actingAs($guru, 'guru')
            ->postJson(route('api.kuis.settings'), [
                'settings_id' => $settings->id,
                'id_kuis' => 'KUIS-BARU',
                'nama_kuis' => 'Nama Baru',
                'kkm' => 80,
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kuis sedang aktif. Tarik ke Draft sebelum mengubah pengaturan.');

        $this->actingAs($guru, 'guru')
            ->postJson(route('api.kuis.store'), [
                'kuis_settings_id' => $settings->id,
                'pertanyaan' => 'Soal baru',
                'tipe' => 'pilihan_ganda',
                'opsi_jawaban' => ['A', 'B'],
                'kunci_jawaban' => ['A'],
                'poin' => 25,
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Kuis sedang aktif. Tarik ke Draft sebelum mengubah soal.');

        $this->assertDatabaseHas('kuis_tik', ['id' => $soal->id, 'pertanyaan' => 'Pertanyaan?']);
    }

    public function test_quiz_cannot_be_published_when_total_points_do_not_exceed_kkm(): void
    {
        [$guru, $settings, $soal] = $this->createQuiz();
        $settings->update(['kkm' => 70]);

        foreach ([69, 70] as $points) {
            $soal->update(['poin' => $points]);

            $this->actingAs($guru, 'guru')
                ->postJson(route('api.kuis.publish', $settings))
                ->assertStatus(422)
                ->assertJsonPath('success', false)
                ->assertJsonPath(
                    'message',
                    "Jumlah poin seluruh soal ({$points}) harus lebih besar dari KKM (70)."
                );

            $this->assertDatabaseHas('kuis_settings', [
                'id' => $settings->id,
                'status' => 'draft',
            ]);
        }

        $soal->update(['poin' => 71]);
        $this->actingAs($guru, 'guru')
            ->postJson(route('api.kuis.publish', $settings))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'published');
    }

    public function test_quiz_editor_sidebar_links_to_dashboard_sections(): void
    {
        [$guru, $settings] = $this->createQuiz();

        $this->actingAs($guru, 'guru')
            ->get(route('kuis.page', $settings))
            ->assertOk()
            ->assertSee('href="'.url('/dashboard?tab=dashboard').'"', false)
            ->assertSee('href="'.url('/dashboard?tab=kelola-materi').'"', false)
            ->assertSee('href="'.url('/dashboard?tab=rekap').'"', false)
            ->assertSee('href="'.url('/dashboard?tab=pengaturan').'"', false);
    }

    public function test_quiz_editor_header_shows_publish_and_unpublish_controls(): void
    {
        [$guru, $settings] = $this->createQuiz();

        $this->actingAs($guru, 'guru')
            ->get(route('kuis.page', $settings))
            ->assertOk()
            ->assertSee('id="btn-publish"', false)
            ->assertSee('Publish Kuis')
            ->assertSee('id="status-badge"', false)
            ->assertSee('id="soal-counter"', false);

        $settings->update(['status' => 'published']);

        $this->actingAs($guru, 'guru')
            ->get(route('kuis.page', $settings))
            ->assertOk()
            ->assertSee('id="btn-publish"', false)
            ->assertSee('Tarik ke Draft')
            ->assertSee('PUBLISHED')
            ->assertSee('id="published-alert"', false)
            ->assertSee('id="settings-published-alert"', false);

        $html = $this->actingAs($guru, 'guru')
            ->get(route('kuis.page', $settings))
            ->getContent();
        $this->assertSame(1, substr_count($html, 'onclick="unpublishKuis()"'));
    }

    public function test_quiz_editor_supports_six_answer_options_without_essay_type(): void
    {
        [$guru, $settings] = $this->createQuiz();

        $response = $this->actingAs($guru, 'guru')
            ->get(route('kuis.page', $settings));

        $response->assertOk()
            ->assertSee('id="tile-f"', false)
            ->assertSee('id="opsi-f"', false)
            ->assertSee('4 dari 6 opsi')
            ->assertSee('Tambah Opsi E')
            ->assertSee('id="tile-a" onclick=', false)
            ->assertSee('Maksimal hingga opsi F')
            ->assertSee('data-tipe="pilihan_ganda"', false)
            ->assertSee('data-tipe="multiple_answer"', false)
            ->assertDontSee('data-tipe="essay"', false);

        $html = $response->getContent();
        $wrapperPosition = strpos($html, '<div id="soal-form-wrapper"');
        $toolbarPosition = strpos($html, '<div id="type-toolbar"');
        $formPosition = strpos($html, '<form id="soal-form"');

        $this->assertNotFalse($wrapperPosition);
        $this->assertNotFalse($toolbarPosition);
        $this->assertNotFalse($formPosition);
        $this->assertLessThan($toolbarPosition, $wrapperPosition);
        $this->assertLessThan($formPosition, $toolbarPosition);

        $this->postJson(route('api.kuis.store'), [
            'kuis_settings_id' => $settings->id,
            'pertanyaan' => 'Pertanyaan dengan enam opsi?',
            'tipe' => 'pilihan_ganda',
            'opsi_jawaban' => ['A', 'B', 'C', 'D', 'E', 'F'],
            'kunci_jawaban' => ['F'],
            'poin' => 25,
        ])
            ->assertCreated()
            ->assertJsonPath('data.opsi_jawaban.5', 'F')
            ->assertJsonPath('data.kunci_jawaban.0', 'F');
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
        $soal->update([
            'tipe' => 'multiple_answer',
            'opsi_jawaban' => ['gambar 1', 'gambar 2', 'gambar 5'],
            'kunci_jawaban' => ['D', 'E'],
        ]);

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
            ->assertJsonPath('data.soal.0.jumlah_jawaban_benar', 2)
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

    public function test_quiz_submit_scores_each_answer_once_by_question_points_and_returns_encouragement(): void
    {
        [, $settings, $firstQuestion] = $this->createQuiz();
        $settings->update(['status' => 'published', 'kkm' => 70]);
        $firstQuestion->update([
            'opsi_jawaban' => ['Benar', 'Salah'],
            'kunci_jawaban' => ['A'],
            'poin' => 2,
        ]);
        $secondQuestion = KuisTik::create([
            'materi_id' => $settings->materi_id,
            'kuis_settings_id' => $settings->id,
            'id_soal' => 'SOAL-BERBOBOT',
            'pertanyaan' => 'Pertanyaan kedua?',
            'tipe' => 'pilihan_ganda',
            'opsi_jawaban' => ['Benar', 'Salah'],
            'kunci_jawaban' => ['A'],
            'poin' => 3,
            'urutan' => 2,
        ]);
        $settings->update(['tampilkan_pembahasan' => true]);

        $this->withoutMiddleware()
            ->postJson(route('api.kuis.submit', $settings->id_kuis), [
                'jawaban' => [
                    [
                        'id_soal' => $firstQuestion->id,
                        'jawaban' => ['Benar'],
                        'teks' => 'Benar',
                        'pilihan' => 'A',
                    ],
                    [
                        'id_soal' => $firstQuestion->id,
                        'jawaban' => ['Benar'],
                        'teks' => 'Benar',
                        'pilihan' => 'A',
                    ],
                    [
                        'id_soal' => $secondQuestion->id,
                        'jawaban' => ['Salah'],
                        'teks' => 'Salah',
                        'pilihan' => 'B',
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.poin_dapat', 2)
            ->assertJsonPath('data.total_poin', 5)
            ->assertJsonPath('data.persentase', 40)
            ->assertJsonPath('data.nilai_akhir', 40)
            ->assertJsonPath('data.lulus', false)
            ->assertJsonPath('data.pesan', 'Belum lulus kali ini. Pelajari kembali materi yang belum dikuasai, lalu coba lagi. Jangan menyerah, kamu pasti bisa!')
            ->assertJsonCount(2, 'data.hasil_per_soal');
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
            'konten' => '<p>Konten</p>',
            'estimasi_waktu' => 30,
            'tingkat_kesulitan' => 1,
            'published' => true,
        ]);
    }
}
