<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\KuisSettings;
use App\Models\Attachment;
use App\Models\KuisTik;
use App\Models\MateriBelajar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class KelolaKuisController extends Controller
{
    /**
     * GET /kelola-kuis
     */
    public function index()
    {
        $guru = Auth::guard('guru')->user();
        abort_unless($guru instanceof Guru, 401);

        // Semua kuis milik guru ini
        $kuisList = KuisSettings::where('guru_id', $guru->id)
            ->with(['materi', 'soal'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Materi untuk dropdown (opsional saat buat kuis baru)
        $materiList = MateriBelajar::where('guru_id', $guru->id)
            ->orderBy('judul')
            ->get();

        $stats = [
            'total_kuis' => $kuisList->count(),
            'total_soal' => $kuisList->sum(fn ($k) => $k->soal->count()),
            'total_published' => $kuisList->filter(fn ($k) => $k->isPublished())->count(),
            'total_draft' => $kuisList->filter(fn ($k) => $k->isDraft())->count(),
        ];

        return view('kelola-kuis.index', compact('guru', 'kuisList', 'materiList', 'stats'));
    }

    /**
     * POST /kelola-kuis
     * Buat kuis baru (standalone atau terikat materi).
     */
    public function store(Request $request)
    {
        $guru = Auth::guard('guru')->user();
        abort_unless($guru instanceof Guru, 401);

        $validated = $request->validate([
            'nama_kuis' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'kkm' => ['required', 'integer', 'min:0', 'max:100'],
        ], [
            'nama_kuis.required' => 'Nama kuis wajib diisi.',
        ]);

        $validated['guru_id'] = $guru->id;
        $validated['status'] = 'draft';

        $settings = DB::transaction(function () use ($validated) {
            $validated['id_kuis'] = 'TEMP-KUIS-'.substr((string) Str::ulid(), 0, 20);
            $settings = KuisSettings::create($validated);
            $baseId = 'KUIS-'.str_pad((string) $settings->getKey(), 5, '0', STR_PAD_LEFT);
            $generatedId = $baseId;
            while (KuisSettings::where('id_kuis', $generatedId)
                ->where('id', '!=', $settings->getKey())
                ->exists()) {
                $generatedId = $baseId.'-'.substr((string) Str::ulid(), 0, 8);
            }
            $settings->id_kuis = $generatedId;
            $settings->save();

            return $settings;
        });

        return redirect()
            ->route('kuis.page', $settings->id)
            ->with('success', 'Kuis "'.$settings->nama_kuis.'" berhasil dibuat. Mulai tambah soal!');
    }

    /**
     * DELETE /kelola-kuis/{settings}
     */
    public function destroy(int $settings)
    {
        $guru = Auth::guard('guru')->user();
        $kuis = KuisSettings::where('guru_id', $guru->id)->findOrFail($settings);
        $attachments = collect();

        DB::transaction(function () use ($kuis, &$attachments) {
            $soalIds = $kuis->soal()->pluck('id');
            $attachments = Attachment::where('attachable_type', KuisTik::class)
                ->whereIn('attachable_id', $soalIds)
                ->get();

            Attachment::whereKey($attachments->modelKeys())->delete();
            $kuis->delete();
        });

        $failedFileDeletes = [];
        foreach ($attachments as $attachment) {
            $disk = Storage::disk($attachment->disk);
            if ($disk->exists($attachment->path) && ! $disk->delete($attachment->path)) {
                $failedFileDeletes[] = $attachment->id;
                Log::warning('Failed to remove a quiz attachment after deleting its quiz.', [
                    'attachment_id' => $attachment->id,
                    'quiz_id' => $kuis->id,
                ]);
            }
        }

        $message = 'Kuis dan soal terkait berhasil dihapus.';
        if ($failedFileDeletes !== []) {
            $message .= ' Beberapa file lampiran gagal dihapus.';
        }

        return redirect()
            ->route('kelola-kuis')
            ->with($failedFileDeletes === [] ? 'success' : 'warning', $message);
    }
}
