<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\KuisTik;
use App\Models\MateriBelajar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    /**
     * GET /api/attachment/materi/{materi}
     * Ambil lampiran materi untuk form modal guru.
     */
    public function getByMateri(MateriBelajar $materi)
    {
        return response()->json([
            'success' => true,
            'data'    => $materi->attachments()->get()->map(fn ($a) => [
                'id'          => $a->id,
                'nama_file'   => $a->nama_file,
                'url'         => $a->url,
                'ukuran'      => $a->ukuran_readable,
                'boleh_unduh' => (bool) $a->boleh_unduh,
            ]),
        ]);
    }

    /**
     * POST /api/attachment/materi/{materi}
     * Upload berkas lampiran materi.
     */
    public function storeMateri(Request $request, MateriBelajar $materi)
    {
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

