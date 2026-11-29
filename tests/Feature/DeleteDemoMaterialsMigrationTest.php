<?php

namespace Tests\Feature;

use App\Models\KuisTik;
use App\Models\MateriBelajar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeleteDemoMaterialsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_materials_and_their_attachments_are_permanently_deleted(): void
    {
        Storage::fake('public');

        $now = now();
        $guruId = DB::table('gurus')->insertGetId([
            'name' => 'Guru Uji',
            'email' => 'guru-demo-delete@example.test',
            'password' => bcrypt('password123'),
            'role' => 'teacher',
            'sekolah' => 'Sekolah Uji',
            'active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $materiIds = [];
        foreach (['MAT-HTML-01', 'MAT-CSS-02', 'MAT-JS-03', 'BKMP-17'] as $code) {
            $materiIds[$code] = DB::table('materi_belajar')->insertGetId([
                'id_materi' => $code,
                'guru_id' => $guruId,
                'judul' => $code,
                'deskripsi' => 'Materi uji.',
                'kategori' => 'HTML Dasar',
                'konten' => 'Konten uji.',
                'published' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $quizId = DB::table('kuis_tik')->insertGetId([
            'materi_id' => $materiIds['MAT-HTML-01'],
            'id_soal' => 'SOAL-DEMO-001',
            'pertanyaan' => 'Pertanyaan uji?',
            'tipe' => 'pilihan_ganda',
            'opsi_jawaban' => json_encode(['A', 'B']),
            'kunci_jawaban' => 'A',
            'poin' => 10,
            'urutan' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $attachments = [
            [
                'type' => MateriBelajar::class,
                'id' => $materiIds['MAT-HTML-01'],
                'path' => 'demo/materi.pdf',
            ],
            [
                'type' => KuisTik::class,
                'id' => $quizId,
                'path' => 'demo/soal.png',
            ],
        ];

        foreach ($attachments as $attachment) {
            Storage::disk('public')->put($attachment['path'], 'demo');
            DB::table('attachments')->insert([
                'attachable_type' => $attachment['type'],
                'attachable_id' => $attachment['id'],
                'nama_file' => basename($attachment['path']),
                'path' => $attachment['path'],
                'mime_type' => 'application/octet-stream',
                'ukuran' => 4,
                'disk' => 'public',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $migration = require database_path(
            'migrations/2026_11_29_211900_delete_demo_materials.php'
        );
        $migration->up();

        foreach (['MAT-HTML-01', 'MAT-CSS-02', 'MAT-JS-03'] as $code) {
            $this->assertDatabaseMissing('materi_belajar', ['id_materi' => $code]);
        }
        $this->assertDatabaseHas('materi_belajar', ['id_materi' => 'BKMP-17']);
        $this->assertDatabaseMissing('kuis_tik', ['id' => $quizId]);
        $this->assertDatabaseCount('attachments', 0);
        $this->assertFalse(Storage::disk('public')->exists('demo/materi.pdf'));
        $this->assertFalse(Storage::disk('public')->exists('demo/soal.png'));
    }
}
