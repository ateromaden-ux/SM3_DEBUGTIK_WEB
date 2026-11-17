<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KuisSettings;
use App\Models\KuisTik;
use App\Models\MateriBelajar;
use App\Models\ProgressBelajar;
use App\Models\User;
use App\Models\RiwayatNilai;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class KuisApiController extends Controller
{
    public function show(MateriBelajar $materi)
    {
        $settings = KuisSettings::where('materi_id', $materi->id)
            ->where('status', 'published')
            ->first();

        if (! $settings) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis untuk materi ini belum tersedia atau belum dipublish.',
            ], 404);
        }

        $soalList = KuisTik::where('materi_id', $materi->id)
            ->with('attachments')
            ->orderBy('urutan')
            ->get()
            ->map(fn ($s) => $this->formatSoal($s));

        return response()->json([
            'success' => true,
            'data' => [
                'id_kuis' => $settings->id_kuis,
                'judul_materi' => $materi->judul,
                'total_soal' => $soalList->count(),
                'kkm' => $settings->kkm,
                'soal' => $soalList,
            ],
        ]);
    }

    public function submit(Request $request, MateriBelajar $materi)
    {
        $settings = KuisSettings::where('materi_id', $materi->id)
            ->where('status', 'published')
            ->first();

        if (! $settings) {
            return response()->json(['success' => false, 'message' => 'Kuis tidak tersedia.'], 404);
        }

        $request->validate([
            'jawaban' => 'required|array|min:1',
            'jawaban.*.id_soal' => 'required|integer',
            'jawaban.*.jawaban' => 'required|array',
        ]);

        $soalList = KuisTik::where('materi_id', $materi->id)->get();
        $soalMap = $soalList->keyBy('id');

        $poinDapat = 0;
        $totalPoinNonEssay = 0;
        $hasilPerSoal = [];

        foreach ($soalList as $soal) {
            if ($soal->tipe !== 'essay') {
                $totalPoinNonEssay += $soal->poin;
            }
        }

        foreach ($request->jawaban as $item) {
            $soal = $soalMap->get($item['id_soal']);
            if (! $soal) continue;

            $jawabanSiswa = $item['jawaban'];
            $benar = false;

            if ($soal->tipe !== 'essay') {
                $kunciSoal = array_map(fn ($k) => strtolower(trim($k)), $soal->kunci_jawaban ?? []);
                $jawabanNorm = array_map(fn ($j) => strtolower(trim($j)), $jawabanSiswa);
                sort($kunciSoal); sort($jawabanNorm);
                $benar = $kunciSoal === $jawabanNorm;
                $poinDapat += $benar ? $soal->poin : 0;
            }

            $hasilPerSoal[] = [
                'id_soal' => $soal->id,
                'tipe' => $soal->tipe,
                'benar' => $benar,
                'poin_dapat' => $soal->tipe === 'essay' ? null : ($benar ? $soal->poin : 0),
            ];
        }

        $persentase = $totalPoinNonEssay > 0 ? round(($poinDapat / $totalPoinNonEssay) * 100) : 0;
        $nilaiAkhir = $persentase;
        $lulus = $persentase >= $settings->kkm;

        $user = $request->user();
        if ($user instanceof User) {
            DB::transaction(function () use ($user, $materi, $nilaiAkhir, $lulus, $persentase) {
                $jumlahRiwayat = RiwayatNilai::where('user_id', $user->id)
                    ->where('materi_id', $materi->id)
                    ->where('jenis', 'kuis')
                    ->count();

                RiwayatNilai::create([
                    'user_id' => $user->id,
                    'materi_id' => $materi->id,
                    'jenis' => 'kuis',
                    'nilai' => $nilaiAkhir,
                    'percobaan_ke' => $jumlahRiwayat + 1,
                ]);

                ProgressBelajar::updateOrCreate(
                    ['user_id' => $user->id, 'materi_id' => $materi->id],
                    [
                        'nilai_kuis' => $nilaiAkhir,
                        'nilai_akhir' => $nilaiAkhir,
                        'status_selesai' => $lulus,
                        'persentase_selesai' => $persentase,
                        'status' => 'selesai',
                        'selesai_belajar' => now(),
                    ]
                );
            });
        }

        return response()->json([
            'success' => true,
            'data' => [
                'persentase' => $persentase,
                'nilai_akhir' => $nilaiAkhir,
                'lulus' => $lulus,
                'hasil_per_soal' => $hasilPerSoal,
            ],
        ]);
    }

    private function formatSoal(KuisTik $soal): array
    {
        $opsi = $soal->opsi_jawaban ?? [];
        $penj = $soal->penjelasan_opsi ?? [];
        $opsiDenganPenj = collect($opsi)->map(fn ($o, $i) => [
            'teks' => $o,
            'penjelasan' => $penj[$i] ?? null,
        ])->values()->toArray();

        if ($soal->tipe !== 'essay' && count($opsiDenganPenj) > 1) {
            shuffle($opsiDenganPenj);
        }

        return [
            'id' => $soal->id,
            'tipe' => $soal->tipe,
            'pertanyaan' => $soal->pertanyaan,
            'poin' => $soal->poin,
            'opsi' => $opsiDenganPenj,
        ];
    }
}
