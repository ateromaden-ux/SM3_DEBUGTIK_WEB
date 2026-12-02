<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\KuisSettings;
use App\Models\MateriBelajar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GeneratedIdentifiersTest extends TestCase
{
    use RefreshDatabase;

    public function test_module_id_is_generated_immutable_and_material_level_is_removed(): void
    {
        $guru = $this->createGuru();

        $response = $this->actingAs($guru, 'guru')->postJson('/api/kelola-materi', [
            'id_materi' => 'CUSTOM-MODULE-ID',
            'judul' => 'Materi Baru',
            'kategori' => 'HTML Dasar',
            'level' => 'Pemula',
            'deskripsi' => 'Deskripsi materi.',
        ]);

        $response->assertCreated()
            ->assertJsonMissingPath('data.level');

        $materi = MateriBelajar::findOrFail($response->json('data.id'));
        $expectedId = 'MOD-'.str_pad((string) $materi->id, 5, '0', STR_PAD_LEFT);
        $this->assertSame($expectedId, $materi->id_materi);
        $this->assertFalse(Schema::hasColumn('materi_belajar', 'level'));

        $this->actingAs($guru, 'guru')->putJson("/api/kelola-materi/{$materi->id}", [
            'id_materi' => 'CHANGED-MODULE-ID',
            'judul' => 'Materi Baru',
            'level' => 'Lanjutan',
        ])->assertOk()
            ->assertJsonPath('data.id_materi', $expectedId)
            ->assertJsonMissingPath('data.level');
    }

    public function test_duplicate_material_title_is_rejected_when_saving(): void
    {
        $guru = $this->createGuru();
        MateriBelajar::create([
            'id_materi' => 'MOD-00001',
            'guru_id' => $guru->id,
            'judul' => 'Dasar CSS',
            'deskripsi' => 'Materi yang sudah ada.',
            'kategori' => 'CSS Dasar',
            'konten' => '<p>Konten</p>',
            'published' => true,
        ]);

        $this->actingAs($guru, 'guru')
            ->postJson('/api/kelola-materi', [
                'judul' => 'Dasar CSS',
                'kategori' => 'CSS Dasar',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('judul');

        $this->assertDatabaseCount('materi_belajar', 1);
    }

    public function test_quiz_id_is_generated_and_cannot_be_changed_in_settings(): void
    {
        $guru = $this->createGuru();

        $this->actingAs($guru, 'guru')->post(route('kelola-kuis.store'), [
            'nama_kuis' => 'Kuis Baru',
            'id_kuis' => 'CUSTOM-QUIZ-ID',
            'kkm' => 70,
        ])->assertRedirect();

        $settings = KuisSettings::where('guru_id', $guru->id)->firstOrFail();
        $expectedId = 'KUIS-'.str_pad((string) $settings->id, 5, '0', STR_PAD_LEFT);
        $this->assertSame($expectedId, $settings->id_kuis);

        $this->actingAs($guru, 'guru')->postJson(route('api.kuis.settings'), [
            'settings_id' => $settings->id,
            'id_kuis' => 'CHANGED-QUIZ-ID',
            'nama_kuis' => 'Nama Kuis Diubah',
            'kkm' => 75,
        ])->assertOk();

        $this->assertDatabaseHas('kuis_settings', [
            'id' => $settings->id,
            'id_kuis' => $expectedId,
            'nama_kuis' => 'Nama Kuis Diubah',
        ]);
    }

    public function test_generated_codes_do_not_overwrite_existing_manual_codes(): void
    {
        $guru = $this->createGuru();
        $existingMateri = MateriBelajar::create([
            'id_materi' => 'MOD-00002',
            'guru_id' => $guru->id,
            'judul' => 'Materi Lama',
            'deskripsi' => 'Materi yang sudah ada.',
            'kategori' => 'HTML Dasar',
            'konten' => '<p>Konten</p>',
            'published' => true,
        ]);
        KuisSettings::create([
            'guru_id' => $guru->id,
            'nama_kuis' => 'Kuis Lama',
            'id_kuis' => 'KUIS-00002',
            'kkm' => 70,
            'status' => 'draft',
        ]);

        $response = $this->actingAs($guru, 'guru')->postJson('/api/kelola-materi', [
            'judul' => 'Materi Baru',
            'kategori' => 'CSS Dasar',
        ])->assertCreated();
        $newMateri = MateriBelajar::findOrFail($response->json('data.id'));
        $this->assertStringStartsWith('MOD-00002-', $newMateri->id_materi);
        $this->assertSame('MOD-00002', $existingMateri->fresh()->id_materi);

        $this->actingAs($guru, 'guru')->post(route('kelola-kuis.store'), [
            'nama_kuis' => 'Kuis Baru',
            'kkm' => 70,
        ])->assertRedirect();
        $newQuiz = KuisSettings::where('guru_id', $guru->id)->orderByDesc('id')->firstOrFail();
        $this->assertStringStartsWith('KUIS-00002-', $newQuiz->id_kuis);
    }

    private function createGuru(): Guru
    {
        return Guru::create([
            'name' => 'Guru ID Otomatis',
            'email' => 'guru-id-otomatis@example.test',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'Sekolah Uji',
            'active' => true,
        ]);
    }
}
