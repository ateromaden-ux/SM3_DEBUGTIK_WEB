<?php

namespace App\Services;

use App\Models\KuisSettings;
use App\Models\MateriBelajar;
use App\Models\RiwayatNilai;

class RekapGrafikService
{
    public function __construct(private StudentDirectoryService $studentDirectory)
    {
    }

    /**
     * Mengambil perkembangan nilai kuis per minggu untuk satu guru.
     *
     * @param int|string $guruId
     * @param int|string|null $kuisId ID kuis atau 'all'
     * @param int|string|null $materiId Filter materi untuk kompatibilitas endpoint lama
     */
    public function getGrafikData($guruId, $kuisId = null, $materiId = null): array
    {
        $allKuis = KuisSettings::where('guru_id', $guruId)->get();
        $ownedMateriIds = MateriBelajar::where('guru_id', $guruId)
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        $hasMateriFilter = $materiId !== null && $materiId !== '';
        $isAllKuis = ! $hasMateriFilter
            && ($kuisId === null || $kuisId === '' || $kuisId === 'all');
        $selectedKuis = null;
        $selectedMateriId = null;
        $validScope = true;
        $selectedSettings = $allKuis;
        $kkm = 70;
        $kuisJudul = 'Semua Kuis';

        if ($hasMateriFilter) {
            $selectedMateriId = (int) $materiId;
            $validScope = $ownedMateriIds->contains($selectedMateriId);
            $selectedSettings = $validScope
                ? $allKuis->filter(fn ($kuis) => (int) $kuis->materi_id === $selectedMateriId)->values()
                : collect();
            $kuisJudul = $validScope ? 'Materi '.$selectedMateriId : 'Materi tidak ditemukan';
        } elseif (! $isAllKuis) {
            $selectedKuis = $allKuis->first(
                fn ($kuis) => (int) $kuis->id === (int) $kuisId
            );
            $validScope = $selectedKuis !== null;
            $selectedSettings = $selectedKuis ? collect([$selectedKuis]) : collect();

            if ($selectedKuis) {
                $kuisJudul = $selectedKuis->nama_kuis ?? $selectedKuis->id_kuis;
                $kkm = (int) ($selectedKuis->kkm ?? 70);
            } else {
                $kuisJudul = 'Kuis tidak ditemukan';
            }
        } else {
            $kuisPublished = $selectedSettings->where('status', 'published');
            $kkm = $kuisPublished->isNotEmpty()
                ? (int) round($kuisPublished->avg('kkm'))
                : 70;
        }

        $now = now();
        $startOfMonth = $now->copy()->startOfMonth();
        $endOfMonth = $now->copy()->endOfMonth();

        $weeks = [
            1 => [
                'nama' => 'Minggu 1',
                'start' => $startOfMonth->copy()->startOfDay(),
                'end' => $startOfMonth->copy()->addDays(6)->endOfDay(),
            ],
            2 => [
                'nama' => 'Minggu 2',
                'start' => $startOfMonth->copy()->addDays(7)->startOfDay(),
                'end' => $startOfMonth->copy()->addDays(13)->endOfDay(),
            ],
            3 => [
                'nama' => 'Minggu 3',
                'start' => $startOfMonth->copy()->addDays(14)->startOfDay(),
                'end' => $startOfMonth->copy()->addDays(20)->endOfDay(),
            ],
            4 => [
                'nama' => 'Minggu 4',
                'start' => $startOfMonth->copy()->addDays(21)->startOfDay(),
                'end' => $endOfMonth->copy()->endOfDay(),
            ],
        ];

        $students = $this->studentDirectory->activeAccounts();
        $studentsByKey = $students->keyBy('user_key');
        $quizIds = $selectedSettings->pluck('id');
        $legacyMateriIds = $isAllKuis
            ? $ownedMateriIds
            : ($selectedMateriId !== null
                ? collect([$selectedMateriId])
                : collect([(int) ($selectedKuis->materi_id ?? 0)])->filter());

        $riwayatBulanIni = collect();
        if ($validScope && ($quizIds->isNotEmpty() || $legacyMateriIds->isNotEmpty())) {
            $riwayatQuery = RiwayatNilai::where('jenis', 'kuis')
                ->whereBetween('created_at', [
                    $startOfMonth->copy()->startOfDay(),
                    $endOfMonth->copy()->endOfDay(),
                ])
                ->where(function ($query) use ($quizIds, $legacyMateriIds) {
                    if ($quizIds->isNotEmpty()) {
                        $query->whereIn('kuis_settings_id', $quizIds);
                    }

                    if ($legacyMateriIds->isNotEmpty()) {
                        $legacyFilter = fn ($legacyQuery) => $legacyQuery
                            ->whereNull('kuis_settings_id')
                            ->whereIn('materi_id', $legacyMateriIds);

                        if ($quizIds->isNotEmpty()) {
                            $query->orWhere($legacyFilter);
                        } else {
                            $query->where($legacyFilter);
                        }
                    }
                })
                ->whereNotExists(function ($query) {
                    $query->selectRaw('1')
                        ->from('riwayat_nilai as previous_attempt')
                        ->whereColumn('previous_attempt.user_id', 'riwayat_nilai.user_id')
                        ->whereColumn('previous_attempt.user_type', 'riwayat_nilai.user_type')
                        ->whereRaw('COALESCE(previous_attempt.kuis_settings_id, 0) = COALESCE(riwayat_nilai.kuis_settings_id, 0)')
                        ->whereRaw('COALESCE(previous_attempt.total_soal, 0) = COALESCE(riwayat_nilai.total_soal, 0)')
                        ->whereColumn('previous_attempt.percobaan_ke', '<', 'riwayat_nilai.percobaan_ke');
                });

            $riwayatBulanIni = collect($riwayatQuery->get())
                ->filter(fn ($item) => $studentsByKey->has($this->studentKey($item)))
                ->values();
        }

        $labels = [];
        $rataRataKelas = [];
        $jumlahKuisPerMinggu = [];
        $jumlahSiswaPerMinggu = [];

        foreach ($weeks as $wNum => $w) {
            $attemptsInWeek = $riwayatBulanIni->whereBetween('created_at', [$w['start'], $w['end']]);
            $scoresByStudent = $attemptsInWeek
                ->groupBy(fn ($item) => $this->studentKey($item))
                ->map(fn ($attempts) => (int) $attempts->max('nilai'));

            $quizKeys = $selectedSettings
                ->filter(fn ($kuis) => $kuis->status === 'published'
                    && $kuis->created_at >= $w['start']
                    && $kuis->created_at <= $w['end'])
                ->map(fn ($kuis) => 'kuis:'.$kuis->id)
                ->toBase();

            $attemptsInWeek->each(function ($attempt) use ($quizKeys) {
                $quizKeys->push($attempt->kuis_settings_id
                    ? 'kuis:'.$attempt->kuis_settings_id
                    : 'materi:'.$attempt->materi_id);
            });

            $countKuis = $selectedKuis
                ? (int) ($quizKeys->isNotEmpty())
                : $quizKeys->unique()->count();
            $jumlahKuisPerMinggu[] = $countKuis;
            $labels[] = "Minggu {$wNum}";

            $rataRataKelas[] = $scoresByStudent->isNotEmpty()
                ? round($scoresByStudent->avg(), 1)
                : null;
            $jumlahSiswaPerMinggu[] = $scoresByStudent->count();
        }

        $siswaList = $students->map(function (array $student) use ($weeks, $riwayatBulanIni) {
            $studentAttempts = $riwayatBulanIni
                ->filter(fn ($item) => $this->studentKey($item) === $student['user_key']);
            $scores = [];
            foreach ($weeks as $w) {
                $attemptsInWeek = $studentAttempts->whereBetween('created_at', [$w['start'], $w['end']]);
                $scores[] = $attemptsInWeek->isNotEmpty()
                    ? (int) $attemptsInWeek->max('nilai')
                    : null;
            }

            return array_merge($student, ['scores' => $scores]);
        })->values();

        return [
            'kuis_id' => $kuisId,
            'kuis_judul' => $kuisJudul,
            'labels' => $labels,
            'rata_rata_kelas' => $rataRataKelas,
            'jumlah_kuis' => $jumlahKuisPerMinggu,
            'jumlah_siswa' => $students->count(),
            'jumlah_siswa_per_minggu' => $jumlahSiswaPerMinggu,
            'kkm' => $kkm,
            'siswa_list' => $siswaList,
        ];
    }

    private function studentKey($nilai): string
    {
        return (string) $nilai->getAttribute('user_type').':'.(int) $nilai->getAttribute('user_id');
    }
}
