<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LabPraktik;
use App\Models\ProgressBelajar;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LabApiController extends Controller
{
    /**
     * GET /api/lab/{materi}
     * Ambil data lab praktik untuk materi tertentu.
     * Tidak mengembalikan solusi_fix ke client.
     */
    public function getLab($materi_id)
    {
        $lab = LabPraktik::with('materi')->where('materi_id', $materi_id)->first();

        if (!$lab) {
            return response()->json([
                'success' => false,
                'message' => 'Lab praktik tidak ditemukan untuk materi ini.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id'                => $lab->id,
                'id_lab'            => $lab->id_lab,
                'judul'             => $lab->materi?->judul,
                'deskripsi'         => $lab->deskripsi_kasus,
                'kode_awal'         => $lab->kode_soal_awal,
                'tingkat_kesulitan' => $lab->tingkat_kesulitan,
                'poin_max'          => $lab->poin_max,
                'test_cases'        => $lab->test_cases ?? [],
                // solusi_fix TIDAK dikirim ke client
            ],
        ]);
    }

    /**
     * POST /api/lab/{materi}/submit
     * Submit jawaban kode lab siswa.
     */
    public function submitLab(Request $request, $materi_id)
    {
        $request->validate([
            'kode' => 'required|string|max:20000',
        ]);

        $lab = LabPraktik::where('materi_id', $materi_id)->first();

        if (!$lab) {
            return response()->json([
                'success' => false,
                'message' => 'Lab praktik tidak ditemukan untuk materi ini.',
            ], 404);
        }

        // Normalisasi whitespace sebelum membandingkan
        $normalize = fn(string $s): string => preg_replace('/\s+/', ' ', trim($s));

        $kode_siswa = $normalize($request->input('kode'));
        $solusi     = $normalize($lab->solusi_fix ?? '');

        $is_correct = $solusi !== '' && Str::contains($kode_siswa, $solusi);
        $poin       = $is_correct ? $lab->poin_max : 0;

        // Simpan / update progress siswa
        $user = $request->user();
        if ($user) {
            $userType = get_class($user);
            ProgressBelajar::updateOrCreate(
                [
                    'user_id'   => $user->id,
                    'user_type' => $userType,
                    'materi_id' => $materi_id,
                ],
                [
                    'status_lab'          => $is_correct ? 'selesai' : 'proses',
                    'nilai_lab'           => $poin,
                    'terakhir_dipelajari' => now(),
                ]
            );
        }

        return response()->json([
            'success' => true,
            'message' => $is_correct
                ? 'Selamat! Jawabanmu benar.'
                : 'Belum tepat. Coba periksa kembali kodenya.',
            'data' => [
                'is_correct' => $is_correct,
                'poin_dapat' => $poin,
                'poin_max'   => $lab->poin_max,
                'feedback'   => $is_correct
                    ? 'Luar biasa! Bug berhasil diperbaiki. 🎉'
                    : 'Hmm, sepertinya kodenya masih ada bug. Coba lagi!',
            ],
        ]);
    }
}
