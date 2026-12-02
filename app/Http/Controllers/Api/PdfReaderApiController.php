<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\MateriBelajar;
use App\Models\ProgresBaca;
use App\Models\ProgressBelajar;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PdfReaderApiController extends Controller
{
    /**
     * GET /api/materi/{materi}/pdf/{attachment}
     * Streaming inline PDF (untuk pembaca modul).
     */
    public function view(Request $request, MateriBelajar $materi, Attachment $attachment)
    {
        $this->validateMateriAndAttachment($materi, $attachment);

        $disk = Storage::disk($attachment->disk);
        if (! $disk->exists($attachment->path)) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas PDF tidak ditemukan di server.',
            ], 404);
        }

        $filename = $attachment->nama_file;
        $size = $disk->size($attachment->path);

        return response()->stream(function () use ($disk, $attachment) {
            $stream = $disk->readStream($attachment->path);
            if ($stream) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
            'Content-Length' => $size,
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * GET /api/materi/{materi}/pdf/{attachment}/download
     * Unduh PDF dengan Content-Disposition: attachment.
     */
    public function download(Request $request, MateriBelajar $materi, Attachment $attachment)
    {
        $this->validateMateriAndAttachment($materi, $attachment);

        if (! $attachment->boleh_unduh) {
            return response()->json([
                'success' => false,
                'message' => 'Guru tidak mengizinkan pengunduhan untuk berkas ini.',
            ], 403);
        }

        $disk = Storage::disk($attachment->disk);
        if (! $disk->exists($attachment->path)) {
            return response()->json([
                'success' => false,
                'message' => 'Berkas PDF tidak ditemukan di server.',
            ], 404);
        }

        $filename = $attachment->nama_file;
        if (! str_ends_with(strtolower($filename), '.pdf')) {
            $filename .= '.pdf';
        }
        $size = $disk->size($attachment->path);

        return response()->stream(function () use ($disk, $attachment) {
            $stream = $disk->readStream($attachment->path);
            if ($stream) {
                fpassthru($stream);
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . addslashes($filename) . '"',
            'Content-Length' => $size,
        ]);
    }

    /**
     * GET /api/materi/{materi}/progres-baca
     * Daftar progres membaca tiap PDF di materi ini untuk user yang sedang login.
     */
    public function listProgres(Request $request, MateriBelajar $materi)
    {
        if (! $materi->published) {
            return response()->json(['success' => false, 'message' => 'Materi tidak ditemukan.'], 404);
        }

        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Tidak terautentikasi.'], 401);
        }

        $pdfAttachments = $materi->attachments()->where('mime_type', 'application/pdf')->get();

        $progresList = ProgresBaca::where('user_id', $user->id)
            ->where('user_type', get_class($user))
            ->where('materi_id', $materi->id)
            ->get()
            ->keyBy('attachment_id');

        $data = $pdfAttachments->map(function ($att) use ($progresList) {
            $p = $progresList->get($att->id);
            return [
                'attachment_id'   => $att->id,
                'nama_file'       => $att->nama_file,
                'ukuran'          => $att->ukuran_readable,
                'boleh_unduh'     => (bool) $att->boleh_unduh,
                'halaman_terakhir'=> $p ? $p->halaman_terakhir : 1,
                'total_halaman'   => $p ? $p->total_halaman : 1,
                'selesai'         => $p ? (bool) $p->selesai : false,
                'terakhir_dibaca' => $p?->terakhir_dibaca?->toIso8601String(),
            ];
        });

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * PUT /api/materi/{materi}/pdf/{attachment}/progres
     * Upsert progres membaca PDF siswa.
     */
    public function updateProgres(Request $request, MateriBelajar $materi, Attachment $attachment)
    {
        $this->validateMateriAndAttachment($materi, $attachment);

        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Tidak terautentikasi.'], 401);
        }

        $validated = $request->validate([
            'total_halaman'    => 'required|integer|min:1',
            'halaman_terakhir' => 'required|integer|min:1|lte:total_halaman',
        ], [
            'total_halaman.required'    => 'Total halaman wajib diisi.',
            'total_halaman.min'         => 'Total halaman minimal 1.',
            'halaman_terakhir.required' => 'Halaman terakhir wajib diisi.',
            'halaman_terakhir.min'      => 'Halaman terakhir minimal 1.',
            'halaman_terakhir.lte'      => 'Halaman terakhir tidak boleh melebihi total halaman.',
        ]);

        $halamanTerakhir = (int) $validated['halaman_terakhir'];
        $totalHalaman    = (int) $validated['total_halaman'];
        $progres = DB::transaction(function () use (
            $user,
            $materi,
            $attachment,
            $halamanTerakhir,
            $totalHalaman
        ) {
            $progres = ProgresBaca::where('user_id', $user->id)
                ->where('user_type', get_class($user))
                ->where('attachment_id', $attachment->id)
                ->lockForUpdate()
                ->first();

            if (! $progres) {
                $progres = new ProgresBaca([
                    'user_id' => $user->id,
                    'user_type' => get_class($user),
                    'attachment_id' => $attachment->id,
                ]);
            }

            $sudahSelesai = (bool) $progres->selesai;
            $halamanTersimpan = $sudahSelesai
                ? $totalHalaman
                : min($totalHalaman, max($halamanTerakhir, (int) $progres->halaman_terakhir));
            $isSelesai = $sudahSelesai || $halamanTersimpan >= $totalHalaman;

            $progres->fill([
                'materi_id' => $materi->id,
                'halaman_terakhir' => $isSelesai ? $totalHalaman : $halamanTersimpan,
                'total_halaman' => $totalHalaman,
                'selesai' => $isSelesai,
                'terakhir_dibaca' => now(),
            ]);
            $progres->save();

            $this->syncMateriReadingProgress($user, $materi);

            return $progres;
        });

        return response()->json([
            'success' => true,
            'message' => 'Progres membaca berhasil diperbarui.',
            'data'    => [
                'attachment_id'    => $attachment->id,
                'halaman_terakhir' => $progres->halaman_terakhir,
                'total_halaman'    => $progres->total_halaman,
                'selesai'          => (bool) $progres->selesai,
                'terakhir_dibaca'  => $progres->terakhir_dibaca?->toIso8601String(),
            ],
        ]);
    }

    /**
     * Hitung rata-rata progres baca seluruh PDF pada materi dan sinkronkan ke progress_belajar
     */
    private function syncMateriReadingProgress($user, MateriBelajar $materi): void
    {
        $allPdf = $materi->attachments()->where('mime_type', 'application/pdf')->get();
        if ($allPdf->isEmpty()) {
            return;
        }

        $allProgres = ProgresBaca::where('user_id', $user->id)
            ->where('user_type', get_class($user))
            ->where('materi_id', $materi->id)
            ->get()
            ->keyBy('attachment_id');

        $totalPersen = 0.0;
        $semuaSelesai = true;

        foreach ($allPdf as $pdf) {
            $p = $allProgres->get($pdf->id);
            if ($p && $p->total_halaman > 0) {
                $persen = min(100.0, ($p->halaman_terakhir / $p->total_halaman) * 100.0);
                $totalPersen += $persen;
                if (! $p->selesai) {
                    $semuaSelesai = false;
                }
            } else {
                $semuaSelesai = false;
            }
        }

        $rataPersen = (int) round($totalPersen / $allPdf->count());
        $rataPersen = max(0, min(100, $rataPersen));

        // Update atau create di progress_belajar tanpa merusak nilai kuis/lab
        $progressBelajar = ProgressBelajar::firstOrNew([
            'user_id'   => $user->id,
            'user_type' => get_class($user),
            'materi_id' => $materi->id,
        ]);

        $progressBelajar->persentase_selesai = $rataPersen;

        if ($rataPersen > 0 && empty($progressBelajar->mulai_belajar)) {
            $progressBelajar->mulai_belajar = now();
        }

        if ($rataPersen > 0 && $progressBelajar->status === 'belum_mulai') {
            $progressBelajar->status = 'sedang_belajar';
        }

        if ($semuaSelesai && $rataPersen >= 100) {
            if ($progressBelajar->status !== 'selesai') {
                $progressBelajar->status = 'selesai';
                $progressBelajar->status_selesai = true;
                $progressBelajar->selesai_belajar = now();
            }
        }

        $progressBelajar->save();
    }

    private function validateMateriAndAttachment(MateriBelajar $materi, Attachment $attachment): void
    {
        if (! $materi->published) {
            abort(response()->json([
                'success' => false,
                'message' => 'Materi tidak tersedia atau belum dipublikasikan.',
            ], 404));
        }

        if ($attachment->attachable_type !== MateriBelajar::class || (int) $attachment->attachable_id !== (int) $materi->id) {
            abort(response()->json([
                'success' => false,
                'message' => 'Berkas lampiran tidak ditemukan pada materi ini.',
            ], 404));
        }

        if (! $attachment->isPdf()) {
            abort(response()->json([
                'success' => false,
                'message' => 'Berkas lampiran bukan dokumen PDF.',
            ], 400));
        }
    }
}

