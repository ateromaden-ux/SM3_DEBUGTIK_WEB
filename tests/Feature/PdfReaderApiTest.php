<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Guru;
use App\Models\MateriBelajar;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PdfReaderApiTest extends TestCase
{
    use RefreshDatabase;

    private Student $student;
    private string $token;
    private MateriBelajar $materi;
    private Attachment $pdfAllowed;
    private Attachment $pdfForbidden;
    private Attachment $image;
    private Attachment $docx;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $guru = Guru::create([
            'name'     => 'Guru TIK',
            'email'    => 'guru.tik@sekolah.sch.id',
            'password' => bcrypt('password123'),
            'role'     => 'teacher',
            'sekolah'  => 'SMAN 1 DebugTIK',
            'active'   => true,
        ]);

        $user = \App\Models\User::create([
            'id'       => 1,
            'name'     => 'Budi Siswa',
            'email'    => 'budi.siswa@sekolah.sch.id',
            'password' => bcrypt('password123'),
        ]);

        $this->student = Student::create([
            'id'       => 1,
            'name'     => 'Budi Siswa',
            'email'    => 'budi.siswa@sekolah.sch.id',
            'password' => 'password123',
            'kelas'    => 'XII-7',
            'active'   => true,
        ]);
        $this->token = $this->student->createApiToken('test-suite');

        $this->materi = MateriBelajar::create([
            'id_materi'         => 'MOD-TIK-01',
            'judul'             => 'Pemrograman Web Dasar',
            'deskripsi'         => 'Materi pembelajaran PDF',
            'kategori'          => 'HTML Dasar',
            'level'             => 'Pemula',
            'published'         => true,
            'guru_id'           => $guru->id,
            'tingkat_kesulitan' => 1,
            'estimasi_waktu'    => 0,
        ]);

        // Simpan file palsu
        $file1 = UploadedFile::fake()->create('modul_1.pdf', 100, 'application/pdf');
        $path1 = $file1->store('attachments/materi/' . $this->materi->id, 'public');
        $this->pdfAllowed = $this->materi->attachments()->create([
            'nama_file'   => 'modul_1.pdf',
            'path'        => $path1,
            'mime_type'   => 'application/pdf',
            'ukuran'      => 102400,
            'disk'        => 'public',
            'boleh_unduh' => true,
        ]);

        $file2 = UploadedFile::fake()->create('modul_rahasia.pdf', 50, 'application/pdf');
        $path2 = $file2->store('attachments/materi/' . $this->materi->id, 'public');
        $this->pdfForbidden = $this->materi->attachments()->create([
            'nama_file'   => 'modul_rahasia.pdf',
            'path'        => $path2,
            'mime_type'   => 'application/pdf',
            'ukuran'      => 51200,
            'disk'        => 'public',
            'boleh_unduh' => false,
        ]);

        $imageFile = UploadedFile::fake()->image('diagram.png');
        $imagePath = $imageFile->store('attachments/materi/' . $this->materi->id, 'public');
        $this->image = $this->materi->attachments()->create([
            'nama_file'   => 'diagram.png',
            'path'        => $imagePath,
            'mime_type'   => 'image/png',
            'ukuran'      => 1024,
            'disk'        => 'public',
            'boleh_unduh' => true,
        ]);

        $docxFile = UploadedFile::fake()->create(
            'panduan.docx',
            10,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        );
        $docxPath = $docxFile->store('attachments/materi/' . $this->materi->id, 'public');
        $this->docx = $this->materi->attachments()->create([
            'nama_file'   => 'panduan.docx',
            'path'        => $docxPath,
            'mime_type'   => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'ukuran'      => 10240,
            'disk'        => 'public',
            'boleh_unduh' => false,
        ]);
    }

    public function test_view_pdf_requires_authentication(): void
    {
        $response = $this->getJson("/api/materi/{$this->materi->id}/pdf/{$this->pdfAllowed->id}");
        $response->assertStatus(401);
    }

    public function test_view_pdf_inline_success_with_token(): void
    {
        $response = $this->get("/api/materi/{$this->materi->id}/pdf/{$this->pdfAllowed->id}", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
                 ->assertHeader('Content-Type', 'application/pdf')
                 ->assertHeader('Content-Disposition', 'inline; filename="modul_1.pdf"');
    }

    public function test_download_pdf_success_when_boleh_unduh_is_true(): void
    {
        $response = $this->get("/api/materi/{$this->materi->id}/pdf/{$this->pdfAllowed->id}/download", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
                 ->assertHeader('Content-Type', 'application/pdf')
                 ->assertHeader('Content-Disposition', 'attachment; filename="modul_1.pdf"');
    }

    public function test_download_pdf_fails_403_when_boleh_unduh_is_false(): void
    {
        $response = $this->getJson("/api/materi/{$this->materi->id}/pdf/{$this->pdfForbidden->id}/download", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(403)
                 ->assertJsonPath('success', false);
    }

    public function test_view_image_and_docx_inline_with_token(): void
    {
        $imageResponse = $this->get("/api/materi/{$this->materi->id}/attachments/{$this->image->id}", [
            'Authorization' => "Bearer {$this->token}",
        ]);
        $imageResponse->assertStatus(200)
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', "inline; filename*=UTF-8''diagram.png");

        $docxResponse = $this->get("/api/materi/{$this->materi->id}/attachments/{$this->docx->id}", [
            'Authorization' => "Bearer {$this->token}",
        ]);
        $docxResponse->assertStatus(200)
            ->assertHeader(
                'Content-Type',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            );
    }

    public function test_download_attachment_respects_boleh_unduh(): void
    {
        $response = $this->getJson(
            "/api/materi/{$this->materi->id}/attachments/{$this->docx->id}/download",
            ['Authorization' => "Bearer {$this->token}"]
        );

        $response->assertStatus(403)
            ->assertJsonPath('success', false);
    }

    public function test_view_attachment_fails_when_it_belongs_to_another_materi(): void
    {
        $materiLain = MateriBelajar::create([
            'id_materi'         => 'MOD-TIK-02',
            'judul'             => 'CSS Flexbox',
            'kategori'          => 'CSS Dasar',
            'level'             => 'Pemula',
            'published'         => true,
            'guru_id'           => $this->materi->guru_id,
            'tingkat_kesulitan' => 1,
            'estimasi_waktu'    => 0,
        ]);

        $this->getJson(
            "/api/materi/{$materiLain->id}/attachments/{$this->image->id}",
            ['Authorization' => "Bearer {$this->token}"]
        )->assertStatus(404);
    }

    public function test_view_pdf_fails_404_for_attachment_belonging_to_another_materi(): void
    {
        $materiLain = MateriBelajar::create([
            'id_materi'         => 'MOD-TIK-02',
            'judul'             => 'CSS Flexbox',
            'kategori'          => 'CSS Dasar',
            'level'             => 'Pemula',
            'published'         => true,
            'guru_id'           => $this->materi->guru_id,
            'tingkat_kesulitan' => 1,
            'estimasi_waktu'    => 0,
        ]);

        $response = $this->getJson("/api/materi/{$materiLain->id}/pdf/{$this->pdfAllowed->id}", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(404);
    }

    public function test_update_progres_validation_422(): void
    {
        // Halaman terakhir > total halaman
        $response = $this->putJson("/api/materi/{$this->materi->id}/pdf/{$this->pdfAllowed->id}/progres", [
            'halaman_terakhir' => 15,
            'total_halaman'    => 10,
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['halaman_terakhir']);
    }

    public function test_update_progres_upsert_and_sync_progress_belajar(): void
    {
        // 1. Simpan halaman 5 dari 10 (belum selesai)
        $resp1 = $this->putJson("/api/materi/{$this->materi->id}/pdf/{$this->pdfAllowed->id}/progres", [
            'halaman_terakhir' => 5,
            'total_halaman'    => 10,
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $resp1->assertStatus(200)
              ->assertJsonPath('success', true)
              ->assertJsonPath('data.halaman_terakhir', 5)
              ->assertJsonPath('data.selesai', false);

        $this->assertDatabaseCount('progres_baca', 1);

        // 2. Simpan halaman 10 dari 10 (selesai)
        $resp2 = $this->putJson("/api/materi/{$this->materi->id}/pdf/{$this->pdfAllowed->id}/progres", [
            'halaman_terakhir' => 10,
            'total_halaman'    => 10,
        ], [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $resp2->assertStatus(200)
              ->assertJsonPath('data.halaman_terakhir', 10)
              ->assertJsonPath('data.selesai', true);

        // Pastikan tetap 1 baris (upsert tidak duplikasi baris)
        $this->assertDatabaseCount('progres_baca', 1);
    }

    public function test_format_materi_contains_pdf_and_download_endpoints(): void
    {
        $response = $this->getJson("/api/materi/{$this->materi->id}", [
            'Authorization' => "Bearer {$this->token}",
        ]);

        $response->assertStatus(200)
                 ->assertJsonPath('success', true)
                 ->assertJsonStructure([
                     'data' => [
                         'attachments' => [
                             '*' => [
                                 'id', 'nama_file', 'ukuran', 'is_pdf', 'boleh_unduh',
                                 'is_image', 'is_docx', 'pdf_endpoint', 'view_endpoint',
                                 'download_endpoint', 'progres',
                             ],
                         ],
                     ],
                 ]);
    }
}

