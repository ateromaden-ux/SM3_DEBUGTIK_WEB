<?php

namespace App\Services;

use App\Models\KuisSettings;
use App\Models\MateriBelajar;
use App\Models\RiwayatNilai;
use App\Models\Student;
use App\Models\User;

class RekapGrafikService
{
    /**
     * Mengambil data perkembangan nilai kuis per minggu (Minggu 1 - Minggu 4).
     * Sumbu X menampilkan minggu serta jumlah kuis yang ada pada minggu tersebut.
     *
     * @param int|string $guruId
     * @param int|string|null $kuisId 'all' atau ID kuis tertentu
     * @return array
     */
    public function getGrafikData($guruId, $kuisId = null)
    {
        // 1. Tentukan Kuis yang dipilih
        $isSpecificKuis = $kuisId && $kuisId !== 'all';
        $selectedKuis = null;
        $materiIds = collect();
        $kkm = 70;
        $kuisJudul = 'Semua Kuis';

        if ($isSpecificKuis) {
            $selectedKuis = KuisSettings::where('guru_id', $guruId)->where('id', $kuisId)->first()
                ?? KuisSettings::where('guru_id', $guruId)->where('materi_id', $kuisId)->first()
                ?? KuisSettings::find($kuisId);

            if ($selectedKuis) {
                $kuisJudul = $selectedKuis->nama_kuis;
                $kkm = (int) ($selectedKuis->kkm ?? 70);
                $mId = $selectedKuis->materi_id ?? MateriBelajar::where('guru_id', $guruId)->first()?->id ?? 5;
                $materiIds = collect([(int) $mId]);
            }
        } else {
            $allKuis = KuisSettings::where('guru_id', $guruId)->get();
            if ($allKuis->isNotEmpty()) {
                $kkm = (int) round($allKuis->avg('kkm') ?? 70);
                $materiIds = $allKuis->map(function ($k) use ($guruId) {
                    return (int) ($k->materi_id ?? MateriBelajar::where('guru_id', $guruId)->first()?->id ?? 5);
                })->unique()->filter();
            } else {
                $materiIds = MateriBelajar::where('guru_id', $guruId)->pluck('id');
            }
        }

        // 2. Definisi 4 rentang minggu dalam bulan berjalan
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

        // 3. Ambil daftar siswa untuk dropdown
        $students = Student::all(['id', 'name']);
        $users = User::where(function ($q) {
            $q->where('role', 'siswa')
                ->orWhere('role', 'student');
        })->get(['id', 'name']);
        $allStudents = $students->isNotEmpty() ? $students : $users;

        // 4. Ambil semua RiwayatNilai kuis guru ini dalam bulan berjalan
        $riwayatQuery = RiwayatNilai::where('jenis', 'kuis')
            ->whereIn('materi_id', $materiIds)
            ->whereBetween('created_at', [$startOfMonth->copy()->startOfDay(), $endOfMonth->copy()->endOfDay()])
            ->with('user');

        $riwayatBulanIni = $riwayatQuery->get();

        // 5. Hitung data per minggu (jumlah kuis & rata-rata nilai kelas)
        $labels = [];
        $rataRataKelas = [];
        $jumlahKuisPerMinggu = [];

        foreach ($weeks as $wNum => $w) {
            // Hitung ada berapa kuis di minggu ini
            if ($isSpecificKuis && $selectedKuis) {
                $hasCreated = $selectedKuis->created_at >= $w['start'] && $selectedKuis->created_at <= $w['end'];
                $hasAttempt = $riwayatBulanIni->whereBetween('created_at', [$w['start'], $w['end']])->isNotEmpty();
                $countKuis = ($hasCreated || $hasAttempt) ? 1 : 0;
            } else {
                $kuisCreated = KuisSettings::where('guru_id', $guruId)
                    ->whereBetween('created_at', [$w['start'], $w['end']])
                    ->count();
                $kuisAttempted = $riwayatBulanIni->whereBetween('created_at', [$w['start'], $w['end']])
                    ->pluck('materi_id')
                    ->unique()
                    ->count();
                $countKuis = max($kuisCreated, $kuisAttempted);
            }

            $jumlahKuisPerMinggu[] = $countKuis;
            $labels[] = "Minggu {$wNum} ({$countKuis} Kuis)";

            // Nilai rata-rata kelas di minggu ini (berdasarkan skor terbaik tiap siswa)
            $attemptsInWeek = $riwayatBulanIni->whereBetween('created_at', [$w['start'], $w['end']]);
            if ($attemptsInWeek->isNotEmpty()) {
                $bestPerStudent = $attemptsInWeek->groupBy(fn ($item) => ($item->user_type ?? '') . '_' . $item->user_id)
                    ->map(fn ($items) => $items->max('nilai'));
                $rataRataKelas[] = round($bestPerStudent->avg(), 1);
            } else {
                $rataRataKelas[] = 0;
            }
        }

        // 6. Susun nilai per siswa per minggu
        $siswaList = $allStudents->map(function ($s) use ($weeks, $riwayatBulanIni) {
            $studentAttempts = $riwayatBulanIni->filter(fn ($item) => (int) $item->user_id === (int) $s->id);

            $scores = [];
            foreach ($weeks as $w) {
                $attemptsInWeek = $studentAttempts->whereBetween('created_at', [$w['start'], $w['end']]);
                if ($attemptsInWeek->isNotEmpty()) {
                    $scores[] = (int) $attemptsInWeek->max('nilai');
                } else {
                    $scores[] = 0;
                }
            }

            return [
                'user_id' => $s->id,
                'nama' => $s->name,
                'scores' => $scores,
            ];
        })->values();

        return [
            'kuis_id' => $kuisId,
            'kuis_judul' => $kuisJudul,
            'labels' => $labels,
            'rata_rata_kelas' => $rataRataKelas,
            'jumlah_kuis' => $jumlahKuisPerMinggu,
            'kkm' => $kkm,
            'siswa_list' => $siswaList,
        ];
    }
}
