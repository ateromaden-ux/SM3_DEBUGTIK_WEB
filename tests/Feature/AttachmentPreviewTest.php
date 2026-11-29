<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\Guru;
use App\Models\MateriBelajar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttachmentPreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_teacher_can_preview_pdf_inline_from_the_material_attachment_list(): void
    {
        [$guru, $materi, $attachment] = $this->createAttachment(
            'guide.pdf',
            'application/pdf',
            'application/pdf'
        );

        $this->actingAs($guru, 'guru')
            ->getJson(route('api.attachment.materi.get', $materi))
            ->assertOk()
            ->assertJsonPath('data.0.is_pdf', true)
            ->assertJsonPath('data.0.view_url', route('api.attachment.materi.view', $attachment));

        $this->actingAs($guru, 'guru')
            ->get(route('api.attachment.materi.view', $attachment))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', "inline; filename*=UTF-8''guide.pdf");
    }

    public function test_teacher_can_preview_raster_images_inline(): void
    {
        [$guru, $materi, $attachment] = $this->createAttachment(
            'diagram.png',
            'image/png',
            'png contents'
        );

        $this->actingAs($guru, 'guru')
            ->getJson(route('api.attachment.materi.get', $materi))
            ->assertOk()
            ->assertJsonPath('data.0.is_image', true)
            ->assertJsonPath('data.0.view_url', route('api.attachment.materi.view', $attachment));

        $this->actingAs($guru, 'guru')
            ->get(route('api.attachment.materi.view', $attachment))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Content-Disposition', "inline; filename*=UTF-8''diagram.png");
    }

    public function test_teacher_cannot_preview_another_teachers_attachment(): void
    {
        [, , $attachment] = $this->createAttachment(
            'guide.pdf',
            'application/pdf',
            'application/pdf'
        );
        $otherTeacher = $this->createGuru('other');

        $this->actingAs($otherTeacher, 'guru')
            ->get(route('api.attachment.materi.view', $attachment))
            ->assertNotFound();
    }

    public function test_unsupported_file_types_do_not_receive_a_preview_url(): void
    {
        [$guru, $materi, $attachment] = $this->createAttachment(
            'document.svg',
            'image/svg+xml',
            '<svg></svg>'
        );

        $this->actingAs($guru, 'guru')
            ->getJson(route('api.attachment.materi.get', $materi))
            ->assertOk()
            ->assertJsonPath('data.0.view_url', null)
            ->assertJsonPath('data.0.is_image', false);

        $this->actingAs($guru, 'guru')
            ->getJson(route('api.attachment.materi.view', $attachment))
            ->assertStatus(415);
    }

    private function createAttachment(string $filename, string $mimeType, string $contents): array
    {
        $guru = $this->createGuru();
        $materi = MateriBelajar::create([
            'id_materi' => 'MOD-'.$guru->id,
            'guru_id' => $guru->id,
            'judul' => 'Materi Lampiran',
            'deskripsi' => 'Materi untuk menguji pratinjau lampiran.',
            'kategori' => 'HTML Dasar',
            'konten' => '<p>Materi</p>',
            'published' => true,
        ]);
        $path = "attachments/materi/{$materi->id}/{$filename}";
        Storage::disk('public')->put($path, $contents);

        $attachment = $materi->attachments()->create([
            'nama_file' => $filename,
            'path' => $path,
            'mime_type' => $mimeType,
            'ukuran' => strlen($contents),
            'disk' => 'public',
            'boleh_unduh' => true,
        ]);

        return [$guru, $materi, $attachment];
    }

    private function createGuru(string $suffix = 'owner'): Guru
    {
        return Guru::create([
            'name' => 'Guru '.$suffix,
            'email' => "guru-{$suffix}@example.test",
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'Sekolah Uji',
            'active' => true,
        ]);
    }
}
