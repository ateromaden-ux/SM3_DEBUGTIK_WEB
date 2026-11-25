<?php

namespace App\Http\Controllers;

use App\Models\Guru;
use App\Models\KuisSettings;
use App\Models\MateriBelajar;
use App\Models\ProgressBelajar;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $guru = Auth::guard('guru')->user();

        // Stats untuk dashboard
        $totalModul = MateriBelajar::where('published', true)->count();
        // Penugasan aktif = kuis yang sudah published milik guru ini
        $totalPenugasan = KuisSettings::where('status', 'published')
            ->whereHas('materi', fn ($q) => $q->where('guru_id', $guru->id))
            ->count();
        $totalSiswa = Student::count() + User::count();

        // Nilai stats
        $rataRataNilaiKuis = ProgressBelajar::whereNotNull('nilai_kuis')->avg('nilai_kuis') ?? 0;
        $rataRataNilaiLab = ProgressBelajar::whereNotNull('nilai_lab')->avg('nilai_lab') ?? 0;
        $totalErrorKode = 0; // TODO: add error tracking

        // Materi list (for manage materials section) - ALL materials for this guru
        $materiList = MateriBelajar::where('guru_id', $guru->id)
            ->orderBy('created_at', 'desc')
            ->with(['kuis', 'kuisSettings'])
            ->get();

        // Kuis list (for sidebar dropdown) - ALL kuis for this guru
        $kuisList = KuisSettings::where('guru_id', $guru->id)
            ->with(['materi'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Metrics
        $metrics = [
            'total_modul' => $materiList->count(),
            'total_kuis' => KuisSettings::where('guru_id', $guru->id)
                ->where('status', 'published')
                ->count(),
            'siswa_online' => 36, // TODO: track active students
            'total_siswa' => User::count(),
        ];

        // Materi IDs milik guru ini (termasuk materi yang terikat kuis guru ini)
        $guruMateriIds = $materiList->pluck('id')
            ->merge($kuisList->pluck('materi_id'))
            ->filter()
            ->unique();

        // Rekap Nilai Siswa: HANYA siswa yang telah selesai melakukan kuis
        $progressSiswaQuery = ProgressBelajar::with(['user', 'materi.kuisSettings'])
            ->whereNotNull('nilai_kuis');

        if ($guruMateriIds->isNotEmpty()) {
            $progressSiswaQuery->whereIn('materi_id', $guruMateriIds);
        }

        $progressSiswa = $progressSiswaQuery
            ->orderBy('updated_at', 'desc')
            ->get();

        return view('dashboard-guru', compact(
            'guru',
            'totalModul',
            'totalPenugasan',
            'totalSiswa',
            'rataRataNilaiKuis',
            'rataRataNilaiLab',
            'totalErrorKode',
            'materiList',
            'kuisList',
            'progressSiswa',
            'metrics'
        ));
    }
}
