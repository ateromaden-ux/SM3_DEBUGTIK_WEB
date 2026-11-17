<?php

namespace App\Services;

use App\Models\KuisSettings;
use App\Models\MateriBelajar;
use App\Models\RiwayatNilai;
use App\Models\User;

class RekapGrafikService
{
    public function getGrafikData($guruId, $materiId = null)
    {
        $materiQuery = MateriBelajar::query();
        if ($guruId) {
            $materiQuery->where('guru_id', $guruId);
        }
        $materi = $materiId ? ($materiQuery->find($materiId) ?? MateriBelajar::find($materiId)) : ($materiQuery->first() ?? MateriBelajar::first());

        // Baseline 4 percobaan default jika belum ada riwayat pengerjaan kuis
        $defaultLabels = collect([1, 2, 3, 4]);
        $kkm = (int) ($materi ? (KuisSettings::where('materi_id', $materi->id)->value('kkm') ?? 70) : 70);

        // Ambil daftar siswa untuk dropdown
        $allStudents = User::where(function ($q) {
            $q->where('role', 'siswa')
                ->orWhere('role', 'student')
                ->orWhere('id', 4);
        })->get(['id', 'name']);

        $defaultSiswaList = $allStudents->map(fn ($u) => [
            'user_id' => $u->id,
            'nama' => $u->name,
            'scores' => [0, 0, 0, 0],
        ])->values();

        if (! $materi) {
            return [
                'materi_id' => null,
                'materi_judul' => null,
                'labels' => $defaultLabels,
                'rata_rata_kelas' => [0, 0, 0, 0],
                'kkm' => $kkm,
                'kenaikan' => [],
                'siswa_list' => $defaultSiswaList,
            ];
        }

        $riwayat = RiwayatNilai::where('materi_id', $materi->id)
            ->with('user:id,name')
            ->orderBy('percobaan_ke')
            ->get();

        // Jika belum ada nilai sama sekali, ratakan semua ke 0
        if ($riwayat->isEmpty()) {
            return [
                'materi_id' => $materi->id,
                'materi_judul' => $materi->judul,
                'labels' => $defaultLabels,
                'rata_rata_kelas' => [0, 0, 0, 0],
                'kkm' => $kkm,
                'kenaikan' => [],
                'siswa_list' => $defaultSiswaList,
            ];
        }

        $labels = $riwayat->pluck('percobaan_ke')->unique()->sort()->values();
        if ($labels->isEmpty()) {
            $labels = $defaultLabels;
        }

        $rataRata = $labels->map(fn ($p) => round($riwayat->where('percobaan_ke', $p)->avg('nilai') ?? 0, 1));

        $kenaikan = $riwayat->groupBy('user_id')->map(function ($items) {
            $sorted = $items->sortBy('percobaan_ke')->values();
            $first = $sorted->first();
            $last = $sorted->last();
            $prev = $sorted->count() > 1 ? $sorted->get($sorted->count() - 2) : null;

            return [
                'user_id' => $first->user_id,
                'nama' => $first->user->name ?? 'Siswa',
                'nilai_pertama' => $first->nilai,
                'nilai_terakhir' => $last->nilai,
                'kenaikan_total' => $last->nilai - $first->nilai,
                'kenaikan_terakhir' => $prev ? $last->nilai - $prev->nilai : null,
            ];
        })->values();

        $siswaList = $riwayat->groupBy('user_id')->map(function ($items) use ($labels) {
            $first = $items->first();
            $byAttempt = $items->keyBy('percobaan_ke');

            return [
                'user_id' => $first->user_id,
                'nama' => $first->user->name ?? 'Siswa #'.$first->user_id,
                'scores' => $labels->map(fn ($p) => $byAttempt->get($p)?->nilai ?? 0)->values(),
            ];
        })->values();

        return [
            'materi_id' => $materi->id,
            'materi_judul' => $materi->judul,
            'labels' => $labels,
            'rata_rata_kelas' => $rataRata,
            'kkm' => $kkm,
            'kenaikan' => $kenaikan,
            'siswa_list' => $siswaList,
        ];
    }
}
