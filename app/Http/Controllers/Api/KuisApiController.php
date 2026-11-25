<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Guru;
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
    /**
     * GET /api/kuis/daftar
     * Mengambil seluruh kuis yang statusnya published (baik mandiri maupun terikat materi).
     */
    public function daftar(Request $request)
    {
        $user = $request->user();
        $userType = $user ? get_class($user) : null;
        $filterGuruId = $request->query('guru_id');

        $query = KuisSettings::where('status', 'published')
            ->with(['guru', 'materi']);

        if ($filterGuruId && $filterGuruId !== 'all') {
            $query->where('guru_id', (int) $filterGuruId);
        }

        $settingsList = $query->orderBy('published_at', 'desc')->get();

        $data = $settingsList->map(function ($s) use ($user, $userType) {
            // Hitung jumlah soal
            $totalSoal = KuisTik::where(function ($q) use ($s) {
                $q->where('kuis_settings_id', $s->id);
                if ($s->materi_id) {
                    $q->orWhere(function ($q2) use ($s) {
                        $q2->where('materi_id', $s->materi_id)->whereNull('kuis_settings_id');
                    });
                }
            })->count();

            $materiId = $this->resolveMateriId($s);

            // Cek progress pengerjaan jika ada materi_id
            $progres = null;
            if ($user && $materiId) {
                $pb = ProgressBelajar::where('user_id', $user->id)
                    ->where('user_type', $userType)
                    ->where('materi_id', $materiId)
                    ->first();
                if ($pb && ($pb->nilai_kuis !== null || $pb->status === 'selesai' || $pb->status_selesai)) {
                    // Hitung total percobaan dari riwayat
                    $totalPercobaan = RiwayatNilai::where('user_id', $user->id)
                        ->where('user_type', $userType)
                        ->where('materi_id', $materiId)
                        ->where('jenis', 'kuis')
                        ->count();
                    $progres = [
                        'selesai' => (bool) ($pb->status_selesai || $pb->status === 'selesai'),
                        'nilai_kuis' => $pb->nilai_kuis,       // nilai pertama kali (tidak berubah)
                        'status' => $pb->status,
                        'total_percobaan' => $totalPercobaan,  // info percobaan ke berapa
                        'bisa_ulangi' => true,                 // selalu bisa diulangi
                    ];
                }
            }

            return [
                'id' => $s->id,
                'id_kuis' => $s->id_kuis,
                'nama_kuis' => $s->nama_kuis ?? $s->materi?->judul ?? 'Kuis Mandiri',
                'deskripsi' => $s->deskripsi ?? ($s->materi ? 'Materi: ' . $s->materi->judul : 'Evaluasi dan Asesmen Mandiri'),
                'materi_id' => $materiId,
                'kategori' => $s->materi?->kategori ?? 'Kuis Mandiri',
                'kkm' => $s->kkm,
                'total_soal' => $totalSoal > 0 ? $totalSoal : 5,
                'estimasi_menit' => 15,
                'published_at' => $s->published_at?->format('d M Y, H:i'),
                'guru' => $s->guru ? [
                    'id' => $s->guru->id,
                    'name' => $s->guru->name,
                ] : null,
                'progres' => $progres,
            ];
        });

        return response()->json([
            'success' => true,
            'total' => $data->count(),
            'data' => $data,
        ]);
    }

    /**
     * GET /api/kuis/rekap
     * Rekap kuis siswa: daftar guru + statistik agregat per guru / semua.
     */
    public function rekap(Request $request)
    {
        $user = $request->user();
        $userType = $user ? get_class($user) : null;
        $filterGuruId = $request->query('guru_id'); // opsional

        // Ambil semua kuis yang published
        $kuisSettingsQuery = KuisSettings::where('status', 'published');
        if ($filterGuruId && $filterGuruId !== 'all') {
            $kuisSettingsQuery->where('guru_id', (int) $filterGuruId);
        }
        $allPublishedSettings = $kuisSettingsQuery->get();
        $totalKuis = $allPublishedSettings->count();

        // Materi IDs dari kuis yang punya materi (menggunakan resolveMateriId)
        $materiIds = $allPublishedSettings->map(fn ($s) => $this->resolveMateriId($s))->filter()->unique();

        // Ambil progress belajar siswa untuk materi-materi ini
        $progresAll = ProgressBelajar::where('user_id', $user->id)
            ->where('user_type', $userType)
            ->whereIn('materi_id', $materiIds)
            ->get();

        // Hitung kuis yang sudah selesai (ada nilai_kuis atau status selesai)
        $tuntasKuis = $progresAll->filter(fn ($p) => $p->nilai_kuis !== null || $p->status_selesai || $p->status === 'selesai')->count();

        // Rata-rata skor kuis
        $nilaiKuisAll = $progresAll->pluck('nilai_kuis')->filter(fn ($v) => $v !== null);
        $skorRerata = $nilaiKuisAll->count() > 0 ? round($nilaiKuisAll->avg(), 1) : 0;

        // Hitung hari streak dari riwayat_nilai (jenis = kuis)
        $riwayatDates = RiwayatNilai::where('user_id', $user->id)
            ->where('user_type', $userType)
            ->where('jenis', 'kuis')
            ->orderBy('created_at', 'desc')
            ->pluck('created_at')
            ->map(fn ($d) => $d->format('Y-m-d'))
            ->unique()
            ->values();

        $streak = 0;
        $today = now()->format('Y-m-d');
        $checkDate = $today;
        foreach ($riwayatDates as $date) {
            if ($date === $checkDate) {
                $streak++;
                $checkDate = now()->subDays($streak)->format('Y-m-d');
            } else {
                break;
            }
        }

        // Daftar guru yang punya materi atau kuis published
        $guruIdsFromSettings = KuisSettings::where('status', 'published')->pluck('guru_id');
        $guruIdsFromMateri = MateriBelajar::where('published', true)->pluck('guru_id');
        $guruIds = $guruIdsFromSettings->merge($guruIdsFromMateri)->unique()->filter();

        $guruList = Guru::whereIn('id', $guruIds)->get()->map(fn ($g) => [
            'id'   => $g->id,
            'name' => $g->name,
            'mata_pelajaran' => $g->mata_pelajaran,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'skor_rerata'   => $skorRerata,
                'tuntas_kuis'   => $tuntasKuis,
                'total_kuis'    => $totalKuis,
                'hari_streak'   => $streak,
                'guru_list'     => $guruList,
            ],
        ]);
    }

    public function show(Request $request, $identifier)
    {
        $settings = KuisSettings::where('status', 'published')
            ->where(function ($q) use ($identifier) {
                if (is_numeric($identifier)) {
                    $q->where('id', (int) $identifier)
                      ->orWhere('materi_id', (int) $identifier);
                } else {
                    $q->where('id_kuis', $identifier);
                }
            })
            ->first();

        if (! $settings) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis tidak ditemukan atau belum dipublish.',
            ], 404);
        }

        $soalList = KuisTik::where(function ($q) use ($settings) {
            $q->where('kuis_settings_id', $settings->id);
            if ($settings->materi_id) {
                $q->orWhere(function ($q2) use ($settings) {
                    $q2->where('materi_id', $settings->materi_id)->whereNull('kuis_settings_id');
                });
            }
        })
        ->with('attachments')
        ->orderBy('urutan')
        ->get()
        ->map(fn ($s) => $this->formatSoal($s));

        return response()->json([
            'success' => true,
            'data' => [
                'id_kuis' => $settings->id_kuis,
                'settings_id' => $settings->id,
                'materi_id' => $settings->materi_id ?? $settings->id,
                'judul_materi' => $settings->nama_kuis ?? $settings->materi?->judul ?? 'Kuis Mandiri',
                'total_soal' => $soalList->count(),
                'kkm' => $settings->kkm,
                'soal' => $soalList,
            ],
        ]);
    }

    public function submit(Request $request, $identifier)
    {
        $settings = KuisSettings::where('status', 'published')
            ->where(function ($q) use ($identifier) {
                if (is_numeric($identifier)) {
                    $q->where('id', (int) $identifier)
                      ->orWhere('materi_id', (int) $identifier);
                } else {
                    $q->where('id_kuis', $identifier);
                }
            })
            ->first();

        if (! $settings) {
            return response()->json(['success' => false, 'message' => 'Kuis tidak ditemukan atau belum dipublish.'], 404);
        }

        $request->validate([
            'jawaban' => 'required|array|min:1',
            'jawaban.*.id_soal' => 'required|integer',
            'jawaban.*.jawaban' => 'required|array',
        ]);

        $soalList = KuisTik::where(function ($q) use ($settings) {
            $q->where('kuis_settings_id', $settings->id);
            if ($settings->materi_id) {
                $q->orWhere(function ($q2) use ($settings) {
                    $q2->where('materi_id', $settings->materi_id)->whereNull('kuis_settings_id');
                });
            }
        })->get();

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

            $jawabanSiswa = $item['jawaban'] ?? [];
            $jawabanSiswaArr = is_array($jawabanSiswa) ? $jawabanSiswa : [$jawabanSiswa];
            if (isset($item['teks']) && !in_array($item['teks'], $jawabanSiswaArr)) {
                $jawabanSiswaArr[] = $item['teks'];
            }
            if (isset($item['pilihan']) && !in_array($item['pilihan'], $jawabanSiswaArr)) {
                $jawabanSiswaArr[] = $item['pilihan'];
            }

            $benar = false;

            if ($soal->tipe !== 'essay') {
                $opsi = $soal->opsi_jawaban ?? [];
                $rawKunci = $soal->kunci_jawaban;
                $kunciArr = is_array($rawKunci) ? $rawKunci : [$rawKunci];

                // Kumpulkan semua representasi kunci yang valid: teks, huruf (A,B,C..), dan index (0,1,2..)
                $validKunciSet = [];
                foreach ($kunciArr as $k) {
                    $kStr = strtolower(trim((string)$k));
                    $validKunciSet[] = $kStr;
                }

                // Tambahkan representasi alternatif jika kunci adalah huruf/index atau teks opsi
                foreach ($opsi as $idx => $optText) {
                    $optStr = strtolower(trim((string)$optText));
                    $letterStr = strtolower(chr(65 + $idx));
                    $idxStr = (string)$idx;

                    // Jika salah satu bentuk cocok dengan kunci, maka semua bentuknya sah sebagai kunci
                    if (in_array($optStr, $validKunciSet) || in_array($letterStr, $validKunciSet) || in_array($idxStr, $validKunciSet)) {
                        $validKunciSet[] = $optStr;
                        $validKunciSet[] = $letterStr;
                        $validKunciSet[] = $idxStr;
                    }
                }
                $validKunciSet = array_unique($validKunciSet);

                // Periksa apakah jawaban siswa cocok dengan salah satu representasi kunci
                foreach ($jawabanSiswaArr as $j) {
                    $jStr = strtolower(trim((string)$j));

                    // Jika siswa mengirim huruf (misal 'A'), cari juga teks opsi di posisi index tersebut
                    if (strlen($jStr) === 1 && ctype_alpha($jStr)) {
                        $letterIdx = ord($jStr) - ord('a');
                        if (isset($opsi[$letterIdx])) {
                            $optAtLetter = strtolower(trim((string)$opsi[$letterIdx]));
                            if (in_array($optAtLetter, $validKunciSet)) {
                                $benar = true;
                                break;
                            }
                        }
                    }

                    if (in_array($jStr, $validKunciSet)) {
                        $benar = true;
                        break;
                    }
                }

                $poinDapat += $benar ? $soal->poin : 0;
            }

            $hasilPerSoal[] = [
                'id_soal' => $soal->id,
                'tipe' => $soal->tipe,
                'benar' => $benar,
                'poin_dapat' => $soal->tipe === 'essay' ? null : ($benar ? $soal->poin : 0),
            ];
        }

        $persentase = $totalPoinNonEssay > 0 ? (int) round(($poinDapat / $totalPoinNonEssay) * 100) : 0;
        $nilaiAkhir = $persentase;
        $lulus = $persentase >= $settings->kkm;

        $user = $request->user();
        if ($user) {
            $userType = get_class($user);
            DB::transaction(function () use ($user, $userType, $settings, $nilaiAkhir, $lulus, $persentase) {
                $materiId = $this->resolveMateriId($settings);

                if ($materiId) {
                    $jumlahRiwayat = RiwayatNilai::where('user_id', $user->id)
                        ->where('user_type', $userType)
                        ->where('materi_id', $materiId)
                        ->where('jenis', 'kuis')
                        ->count();

                    // Simpan setiap percobaan ke riwayat_nilai
                    RiwayatNilai::create([
                        'user_id' => $user->id,
                        'user_type' => $userType,
                        'materi_id' => $materiId,
                        'jenis' => 'kuis',
                        'nilai' => $nilaiAkhir,
                        'percobaan_ke' => $jumlahRiwayat + 1,
                    ]);

                    // Cek apakah sudah ada progress sebelumnya (pengerjaan pertama)
                    $existingProgress = ProgressBelajar::where('user_id', $user->id)
                        ->where('user_type', $userType)
                        ->where('materi_id', $materiId)
                        ->first();

                    if ($existingProgress && $existingProgress->nilai_kuis !== null) {
                        // Sudah pernah dikerjakan: nilai awal TIDAK diubah,
                        // tetapi status_selesai diperbarui jika lulus
                        $existingProgress->update([
                            'status' => 'selesai',
                            'status_selesai' => (bool) ($existingProgress->status_selesai || $lulus),
                            'selesai_belajar' => now(),
                        ]);
                    } else {
                        // Pengerjaan pertama kali: simpan nilai awal
                        ProgressBelajar::updateOrCreate(
                            [
                                'user_id' => $user->id,
                                'user_type' => $userType,
                                'materi_id' => $materiId,
                            ],
                            [
                                'nilai_kuis' => $nilaiAkhir,
                                'nilai_akhir' => $nilaiAkhir,
                                'status_selesai' => $lulus,
                                'persentase_selesai' => $persentase,
                                'status' => 'selesai',
                                'selesai_belajar' => now(),
                            ]
                        );
                    }
                }
            });
        }

        return response()->json([
            'success' => true,
            'data' => [
                'persentase' => $persentase,
                'nilai_akhir' => $nilaiAkhir,
                'poin_dapat' => $poinDapat,
                'total_poin' => $totalPoinNonEssay,
                'kkm' => $settings->kkm,
                'lulus' => $lulus,
                'hasil_per_soal' => $hasilPerSoal,
            ],
        ]);
    }

    private function formatSoal(KuisTik $soal): array
    {
        $opsi = $soal->opsi_jawaban ?? [];
        $penj = $soal->penjelasan_opsi ?? [];
        $rawKunci = $soal->kunci_jawaban;
        $kunciArr = is_array($rawKunci) ? $rawKunci : [$rawKunci];

        // Cari index opsi yang benar berdasarkan kunci_jawaban
        $correctIndex = 0;
        foreach ($opsi as $idx => $optText) {
            $optStr = strtolower(trim((string)$optText));
            $letterStr = strtolower(chr(65 + $idx)); // 'a', 'b', 'c', ...
            $idxStr = (string)$idx;

            foreach ($kunciArr as $k) {
                $kStr = strtolower(trim((string)$k));
                if ($kStr === $optStr || $kStr === $letterStr || $kStr === $idxStr) {
                    $correctIndex = $idx;
                    break 2;
                }
            }
        }

        // Ambil penjelasan yang sesuai (jika guru mengisi penjelasan)
        $penjelasan = null;
        if (isset($penj[$correctIndex]) && !empty(trim((string)$penj[$correctIndex])) && strtolower(trim((string)$penj[$correctIndex])) !== 'null') {
            $penjelasan = trim((string)$penj[$correctIndex]);
        }

        $opsiDenganPenj = collect($opsi)->map(fn ($o, $i) => [
            'teks' => $o,
            'penjelasan' => $penj[$i] ?? null,
        ])->values()->toArray();

        return [
            'id' => $soal->id,
            'tipe' => $soal->tipe,
            'pertanyaan' => $soal->pertanyaan,
            'poin' => $soal->poin,
            'correct_index' => $correctIndex,
            'penjelasan' => $penjelasan,
            'opsi' => $opsiDenganPenj,
        ];
    }

    /**
     * Resolusi materi_id untuk kuis.
     * Jika kuis mandiri (materi_id null), gunakan materi milik guru tersebut atau materi fallback.
     */
    private function resolveMateriId(KuisSettings $settings): ?int
    {
        if ($settings->materi_id) {
            return (int) $settings->materi_id;
        }
        return MateriBelajar::where('guru_id', $settings->guru_id)->first()?->id
            ?? MateriBelajar::first()?->id;
    }
}
