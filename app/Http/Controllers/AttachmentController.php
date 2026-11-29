<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\KuisTik;
use App\Models\MateriBelajar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    /**
     * GET /api/attachment/materi/{materi}
     * Ambil lampiran materi untuk form modal guru.
     */
    public function getByMateri(MateriBelajar $materi)
    {
        $this->ensureTeacherOwnsMateri($materi);

        return response()->json([
            'success' => true,
            'data'    => $materi->attachments()->get()->map(function ($a) {
                $available = Storage::disk($a->disk)->exists($a->path);

                return [
                    'id'              => $a->id,
                    'nama_file'       => $a->nama_file,
                    'url'             => $available
                        ? route('api.attachment.materi.download', $a, false)
                        : null,
                    'tersedia'        => $available,
                    'view_url'        => $available && $a->canPreviewInBrowser()
                        ? route('api.attachment.materi.view', $a, false)
                        : null,
                    'mime_type'       => $a->mime_type,
                    'icon'            => $a->icon,
                    'is_image'        => $a->isPreviewableImage(),
                    'is_pdf'          => $a->isPdf(),
                    'is_docx'         => $a->isDocx(),
                    'ukuran'          => $a->ukuran_readable,
                    'ukuran_readable' => $a->ukuran_readable,
                    'boleh_unduh'     => (bool) $a->boleh_unduh,
                ];
            }),
        ]);
    }

    /**
     * POST /api/attachment/materi/{materi}
     * Upload berkas lampiran materi.
     */
    public function storeMateri(Request $request, MateriBelajar $materi)
    {
        $this->ensureTeacherOwnsMateri($materi);

        $request->validate([
            'files'         => 'required|array',
            'files.*'       => 'file|max:20480', // maks 20 MB per file
            'boleh_unduh'   => 'nullable|boolean',
        ]);

        $bolehUnduh = $request->boolean('boleh_unduh', true);
        $saved = [];

        foreach ($request->file('files') as $file) {
            $path = $file->store('attachments/materi/' . $materi->id, 'public');
            $att = $materi->attachments()->create([
                'nama_file'   => $file->getClientOriginalName(),
                'path'        => $path,
                'mime_type'   => $file->getMimeType(),
                'ukuran'      => $file->getSize(),
                'disk'        => 'public',
                'boleh_unduh' => $bolehUnduh,
            ]);
            $saved[] = $att;
        }

        return response()->json([
            'success' => true,
            'message' => 'Berkas berhasil diunggah.',
            'data'    => $saved,
        ], 201);
    }

    /**
     * GET /api/attachment/{attachment}/view
     * Streaming preview for supported image and PDF attachments.
     */
    public function viewMateri(Attachment $attachment)
    {
        $this->ensureTeacherOwnsAttachment($attachment);
        abort_unless($attachment->canPreviewInBrowser(), 415);

        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->path), 404);

        $filename = trim(str_replace(["\r", "\n"], '', $attachment->nama_file));
        $mimeType = $attachment->isDocx()
            ? 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            : strtolower((string) $attachment->mime_type);

        return response()->stream(function () use ($disk, $attachment) {
            $stream = $disk->readStream($attachment->path);
            if (! \is_resource($stream)) {
                throw new \RuntimeException('Tidak dapat membaca berkas lampiran.');
            }

            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => "inline; filename*=UTF-8''".rawurlencode($filename),
            'Content-Length' => $disk->size($attachment->path),
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * GET /api/attachment/{attachment}/download
     * Download an attachment without relying on the public storage symlink.
     */
    public function downloadMateri(Attachment $attachment)
    {
        $this->ensureTeacherOwnsAttachment($attachment);

        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->path), 404);

        $path = $attachment->path;
        $filename = trim(str_replace(["\r", "\n"], '', $attachment->nama_file));

        return response()->streamDownload(function () use ($disk, $path) {
            $stream = $disk->readStream($path);
            if (! \is_resource($stream)) {
                throw new \RuntimeException('Tidak dapat membaca berkas lampiran.');
            }

            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, $filename, [
            'Content-Type' => strtolower((string) $attachment->mime_type),
            'Content-Length' => $disk->size($path),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * DELETE /api/attachment/{attachment}
     */
    public function destroy(Attachment $attachment)
    {
        if (Storage::disk($attachment->disk)->exists($attachment->path)) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        }
        $attachment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berkas berhasil dihapus.',
        ]);
    }

    private function ensureTeacherOwnsMateri(MateriBelajar $materi): void
    {
        abort_unless((int) $materi->guru_id === (int) Auth::guard('guru')->id(), 404);
    }

    private function ensureTeacherOwnsAttachment(Attachment $attachment): void
    {
        $materi = $attachment->attachable;
        abort_unless(
            $materi instanceof MateriBelajar
                && (int) $materi->guru_id === (int) Auth::guard('guru')->id(),
            404
        );
    }

    /**
     * GET /api/attachment/soal/{soal}
     */
    public function getBySoal(KuisTik $soal)
    {
        return response()->json([
            'success' => true,
            'data'    => $soal->attachments()->get()->map(fn ($a) => [
                'id'        => $a->id,
                'nama_file' => $a->nama_file,
                'url'       => $a->url,
                'ukuran'    => $a->ukuran_readable,
            ]),
        ]);
    }

    /**
     * POST /api/attachment/soal/{soal}
     */
    public function storeSoal(Request $request, KuisTik $soal)
    {
        $request->validate([
            'files'   => 'required|array',
            'files.*' => 'file|max:20480',
        ]);

        $saved = [];
        foreach ($request->file('files') as $file) {
            $path = $file->store('attachments/soal/' . $soal->id, 'public');
            $att = $soal->attachments()->create([
                'nama_file'   => $file->getClientOriginalName(),
                'path'        => $path,
                'mime_type'   => $file->getMimeType(),
                'ukuran'      => $file->getSize(),
                'disk'        => 'public',
                'boleh_unduh' => false,
            ]);
            $saved[] = $att;
        }

        return response()->json([
            'success' => true,
            'message' => 'Berkas berhasil diunggah.',
            'data'    => $saved,
        ], 201);
    }
}

