<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMateriRequest;
use App\Http\Requests\UpdateMateriRequest;
use App\Models\Guru;
use App\Models\KuisTik;
use App\Models\MateriBelajar;
use App\Services\StudentDirectoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MateriBelajarController extends Controller
{
    /**
     * Ambil guru yang sedang login.
     */
    private function getGuru(): Guru
    {
        $guru = Auth::guard('guru')->user();
        abort_unless($guru instanceof Guru, 401);

        return $guru;
    }

    /**
     * GET /api/kelola-materi/check?field=id_materi|judul&value=X&exclude_id=Y
     * Cek duplikasi real-time dari form.
     */
    public function checkDuplicate(Request $request)
    {
        $field = $request->query('field');
        $value = $request->query('value');
        $excludeId = $request->query('exclude_id');

        if (! in_array($field, ['id_materi', 'judul']) || ! $value) {
            return response()->json(['duplicate' => false]);
        }

        $query = MateriBelajar::where($field, $value);
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return response()->json(['duplicate' => $query->exists()]);
    }

    /**
     * POST /api/kelola-materi
     */
    public function store(StoreMateriRequest $request)
    {
        $validated = $request->validated();
        $validated['guru_id'] = $this->getGuru()->id;
        $validated['published'] = true;
        $validated['deskripsi'] = $validated['deskripsi'] ?? null;
        $validated['konten'] = $validated['konten'] ?? null;
        $validated['tingkat_kesulitan'] = $validated['tingkat_kesulitan'] ?? 1;

        $materi = DB::transaction(function () use ($validated) {
            $validated['id_materi'] = 'TEMP-MOD-'.substr((string) Str::ulid(), 0, 20);
            $materi = MateriBelajar::create($validated);
            $baseId = 'MOD-'.str_pad((string) $materi->getKey(), 5, '0', STR_PAD_LEFT);
            $generatedId = $baseId;
            while (MateriBelajar::where('id_materi', $generatedId)
                ->where('id', '!=', $materi->getKey())
                ->exists()) {
                $generatedId = $baseId.'-'.substr((string) Str::ulid(), 0, 8);
            }
            $materi->id_materi = $generatedId;
            $materi->save();

            return $materi;
        });

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil ditambahkan',
            'data' => $materi->load(['kuis']),
        ], 201);
    }

    /**
     * PUT /api/kelola-materi/{materi}
     */
    public function update(UpdateMateriRequest $request, MateriBelajar $materi)
    {
        $materi->update($request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil diperbarui',
            'data' => $materi->fresh()->load(['kuis']),
        ]);
    }

    /**
     * DELETE /api/kelola-materi/{materi}
     */
    public function destroy(MateriBelajar $materi)
    {
        $materi->delete();

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil dihapus',
        ]);
    }

    /**
     * GET /api/kelola-materi/metrics
     */
    public function getMetrics(StudentDirectoryService $studentDirectory)
    {
        $guru = $this->getGuru();
        $materis = MateriBelajar::where('guru_id', $guru->id)
            ->orderBy('created_at', 'desc')
            ->get();
        $ids = $materis->pluck('id');

        return response()->json([
            'success' => true,
            'data' => [
                'total_modul' => $materis->count(),
                'total_kuis' => KuisTik::whereIn('materi_id', $ids)->count(),
                'total_siswa' => $studentDirectory->activeCount(),
            ],
        ]);
    }
}
