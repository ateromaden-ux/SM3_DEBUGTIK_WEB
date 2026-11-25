<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MateriBelajar;
use App\Models\ProgresBaca;
use Illuminate\Http\Request;

class MateriApiController extends Controller
{
    /**
     * GET /api/materi
     * Daftar semua materi yang published, beserta info kuis jika ada.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $userType = $user ? get_class($user) : null;
        $materi = MateriBelajar::where('published', true)
            ->with(['kuisSettings', 'kuis', 'attachments', 'lab'])
            ->with(['progressBelajar' => function ($q) use ($user, $userType) {
                if ($user) {
                    $q->where('user_id', $user->id)->where('user_type', $userType);
                } else {
                    $q->whereRaw('1 = 0');
                }
            }])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn ($m) => $this->formatMateri($m, false, $user));

        return response()->json([
            'success' => true,
            'total' => $materi->count(),
            'data' => $materi,
        ]);
    }

    /**
     * GET /api/materi/{materi}
     * Detail satu materi + konten + attachment.
     */
    public function show(Request $request, MateriBelajar $materi)
    {
        if (! $materi->published) {
            return response()->json(['success' => false, 'message' => 'Materi tidak tersedia.'], 404);
        }

        $user = $request->user();
        $userType = $user ? get_class($user) : null;
        $materi->load([
            'kuisSettings', 'kuis', 'attachments', 'guru', 'lab',
            'progressBelajar' => function ($q) use ($user, $userType) {
                if ($user) {
                    $q->where('user_id', $user->id)->where('user_type', $userType);
                } else {
                    $q->whereRaw('1 = 0');
                }
            }
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->formatMateri($materi, true, $user),
        ]);
    }

    private function formatMateri(MateriBelajar $m, bool $withKonten = false, $user = null): array
    {
        $progress = $m->progressBelajar->first();

        // Ambil progres baca PDF untuk user saat ini
        $progresBacaMap = collect();
        if ($user) {
            $progresBacaMap = ProgresBaca::where('user_id', $user->id)
                ->where('user_type', get_class($user))
                ->where('materi_id', $m->id)
                ->get()
                ->keyBy('attachment_id');
        }

        $data = [
            'id' => $m->id,
            'id_materi' => $m->id_materi,
            'judul' => $m->judul,
            'deskripsi' => $m->deskripsi,
            'kategori' => $m->kategori,
            'level' => $m->level,
            'estimasi_waktu' => $m->estimasi_waktu,
            'guru' => $m->guru ? ['name' => $m->guru->name] : null,
            'progres' => [
                'status' => $progress ? $progress->status : 'belum_mulai',
                'nilai_kuis' => $progress ? $progress->nilai_kuis : null,
                'nilai_akhir' => $progress ? $progress->nilai_akhir : null,
                'status_selesai' => $progress ? (bool) $progress->status_selesai : false,
                'persentase_selesai' => $progress ? $progress->persentase_selesai : 0,
            ],
            'kuis' => $m->kuisSettings ? [
                'ada' => true,
                'status' => $m->kuisSettings->status,
                'available' => $m->kuisSettings->isPublished(),
                'total_soal' => $m->kuis->count(),
                'kkm' => $m->kuisSettings->kkm,
            ] : ['ada' => false],
            'attachments' => $m->attachments->map(function ($a) use ($m, $progresBacaMap) {
                $pb = $progresBacaMap->get($a->id);
                return [
                    'id' => $a->id,
                    'nama_file' => $a->nama_file,
                    'url' => $a->url,
                    'mime_type' => $a->mime_type,
                    'ukuran' => (int) ($a->ukuran ?? 0),
                    'ukuran_readable' => $a->ukuran_readable,
                    'is_image' => $a->isImage(),
                    'is_pdf' => $a->isPdf(),
                    'boleh_unduh' => (bool) $a->boleh_unduh,
                    'pdf_endpoint' => $a->isPdf() ? "/api/materi/{$m->id}/pdf/{$a->id}" : null,
                    'download_endpoint' => $a->isPdf() ? "/api/materi/{$m->id}/pdf/{$a->id}/download" : null,
                    'progres' => $a->isPdf() ? [
                        'halaman_terakhir' => $pb ? (int) $pb->halaman_terakhir : 1,
                        'total_halaman'    => $pb ? (int) $pb->total_halaman : 1,
                        'selesai'          => $pb ? (bool) $pb->selesai : false,
                        'terakhir_dibaca'  => $pb?->terakhir_dibaca?->toIso8601String(),
                    ] : null,
                ];
            })->values(),
        ];

        if ($withKonten) {
            $data['konten'] = $m->konten;
        }

        // URL PDF (attachment pertama yang is_pdf)
        $data['pdf_url'] = optional($m->attachments->firstWhere(fn($a) => $a->isPdf()))->url;

        // Ringkasan lab
        $data['lab'] = [
            'ada'   => (bool) $m->lab,
            'total' => $m->lab ? 1 : 0,
        ];

        // Pastikan persentase selesai dalam rentang 0–100
        $data['progres']['persentase_selesai'] = max(0, min(100,
            $data['progres']['persentase_selesai'] ?? 0
        ));

        return $data;
    }
}
