<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Guru;
use App\Models\KuisSettings;
use App\Models\KuisTik;
use App\Models\MateriBelajar;
use App\Models\RiwayatNilai;
use App\Models\ProgressBelajar;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Filesystem\FilesystemAdapter;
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

        /** @var \Illuminate\Database\Eloquent\Collection<int, KuisSettings> $settingsList */
        $settingsList = $query->orderBy('published_at', 'desc')->get();

        $data = $settingsList->map(function (KuisSettings $s) use ($user, $userType) {
            $totalSoal = $s->jumlahSoal();

            $materiId = $this->resolveMateriId($s);

            // Progress modul umum tidak cukup untuk menyatakan kuis sudah dikerjakan.
            $progres = null;
            if ($user) {
                $riwayatKuis = RiwayatNilai::where('user_id', $user->id)
                    ->where('user_type', $userType)
                    ->where('kuis_settings_id', $s->id)
                    ->where('jenis', 'kuis')
                    ->orderBy('percobaan_ke')
                    ->get(['nilai', 'percobaan_ke', 'total_soal']);

                $riwayatVersiAktif = $riwayatKuis->where('total_soal', $totalSoal);
                if ($riwayatVersiAktif->isNotEmpty()) {
                    $nilaiTerbaik = $riwayatVersiAktif->max('nilai');
                    $lulus = $nilaiTerbaik >= $s->kkm;
                    $progres = [
                        'selesai' => $lulus,
                        'nilai_kuis' => $nilaiTerbaik,
                        'status' => $lulus ? 'selesai' : 'perlu_perbaikan',
                        'total_percobaan' => $riwayatVersiAktif->count(),
                        'progres_persen' => 100,
                        'bisa_ulangi' => true,
                    ];
                } elseif ($riwayatKuis->isNotEmpty() && $totalSoal > 0) {
                    $jumlahSoalLama = (int) $riwayatKuis->max('total_soal');
                    $riwayatVersiLama = $riwayatKuis->where('total_soal', $jumlahSoalLama);
                    $progresPersen = min(100, (int) floor(($jumlahSoalLama / $totalSoal) * 100));
                    $nilaiTerbaik = (int) floor(($riwayatVersiLama->max('nilai') * $jumlahSoalLama) / $totalSoal);
                    $progres = [
                        'selesai' => false,
                        'nilai_kuis' => $nilaiTerbaik,
                        'status' => 'perlu_perbaikan',
                        'total_percobaan' => $riwayatKuis->count(),
                        'progres_persen' => $progresPersen,
                        'bisa_ulangi' => true,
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
                'total_soal' => $totalSoal,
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

        $quizIds = $allPublishedSettings->pluck('id');

        // Hanya riwayat kuis yang membuktikan kuis benar-benar pernah dikerjakan.
        $jumlahSoalPerKuis = $allPublishedSettings->mapWithKeys(
            fn (KuisSettings $settings) => [$settings->id => $settings->jumlahSoal()]
        );
        $riwayatKuis = RiwayatNilai::where('user_id', $user->id)
            ->where('user_type', $userType)
            ->whereIn('kuis_settings_id', $quizIds)
            ->where('jenis', 'kuis')
            ->get(['kuis_settings_id', 'nilai', 'total_soal'])
            ->filter(fn (RiwayatNilai $attempt) =>
                $attempt->total_soal === $jumlahSoalPerKuis->get($attempt->kuis_settings_id)
            );
        $nilaiKuisAll = $riwayatKuis
            ->groupBy('kuis_settings_id')
            ->map(fn ($attempts) => $attempts->max('nilai'));

        $tuntasKuis = $nilaiKuisAll->count();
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

        // Rekap menampilkan semua akun guru, termasuk yang belum memiliki materi atau kuis.
        $guruList = Guru::where('role', 'teacher')
            ->get()
            ->map(fn ($g) => [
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

    public function show($identifier)
    {
        $settings = $this->findPublishedSettings($identifier);

        if (! $settings) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis tidak ditemukan atau belum dipublish.',
            ], 404);
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, KuisTik> $soalRecords */
        $soalRecords = KuisTik::where(function ($q) use ($settings) {
            $q->where('kuis_settings_id', $settings->id);
            if ($settings->materi_id) {
                $q->orWhere(function ($q2) use ($settings) {
                    $q2->where('materi_id', $settings->materi_id)->whereNull('kuis_settings_id');
                });
            }
        })
        ->with('attachments')
        ->orderBy('urutan')
        ->get();
        $soalList = $soalRecords
            ->map(fn (KuisTik $s) => $this->formatSoal($s));

        return response()->json([
            'success' => true,
            'data' => [
                'id_kuis' => $settings->id_kuis,
                'settings_id' => $settings->id,
                'materi_id' => $settings->materi_id ?? $settings->id,
                'judul_materi' => $settings->nama_kuis ?? $settings->materi?->judul ?? 'Kuis Mandiri',
                'total_soal' => $soalList->count(),
                'kkm' => $settings->kkm,
                'acak_soal' => $settings->acak_soal,
                'acak_jawaban' => $settings->acak_jawaban,
                'soal' => $soalList,
            ],
        ]);
    }

    public function image(Attachment $attachment)
    {
        if (! $attachment->isImage() || $attachment->attachable_type !== KuisTik::class) {
            abort(404);
        }

        $soal = KuisTik::find($attachment->attachable_id);
        if (! $soal) {
            abort(404);
        }

        $published = KuisSettings::where('status', 'published')
            ->where(function ($query) use ($soal) {
                if ($soal->kuis_settings_id) {
                    $query->where('id', $soal->kuis_settings_id);
                }
                if ($soal->materi_id) {
                    $query->orWhere('materi_id', $soal->materi_id);
                }
            })
            ->exists();

        if (! $published) {
            abort(404);
        }

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk($attachment->disk);
        if (! $disk->exists($attachment->path)) {
            abort(404);
        }

        return $disk->response($attachment->path, $attachment->nama_file, [
            'Access-Control-Allow-Origin' => '*',
        ]);
    }

    public function submit(Request $request, $identifier)
    {
        $settings = $this->findPublishedSettings($identifier);

        if (! $settings) {
            return response()->json(['success' => false, 'message' => 'Kuis tidak ditemukan atau belum dipublish.'], 404);
        }

        $request->validate([
            'jawaban' => 'required|array|min:1',
            'jawaban.*.id_soal' => 'required|integer',
            'jawaban.*.jawaban' => 'required|array',
        ]);

        $soalList = $settings->soalAktif()->get();

        $jawabanBySoal = collect($request->jawaban)->keyBy('id_soal');

        $poinDapat = 0;
        $totalPoinNonEssay = 0;
        $hasilPerSoal = [];

        foreach ($soalList as $soal) {
            if ($soal->tipe !== 'essay') {
                $totalPoinNonEssay += $soal->poin;
            }
        }

        foreach ($soalList as $soal) {
            $item = $jawabanBySoal->get($soal->id);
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

                if ($soal->tipe === 'multiple_answer') {
                    $toOptionIndexes = static function (array $values) use ($opsi): ?array {
                        $indexes = [];
                        foreach ($values as $value) {
                            $normalized = strtolower(trim((string) $value));
                            $matchedIndex = null;
                            foreach ($opsi as $index => $option) {
                                if (
                                    $normalized === strtolower(trim((string) $option))
                                    || $normalized === strtolower(chr(65 + $index))
                                    || $normalized === (string) $index
                                ) {
                                    $matchedIndex = $index;
                                    break;
                                }
                            }
                            if ($matchedIndex === null) {
                                return null;
                            }
                            $indexes[] = $matchedIndex;
                        }

                        $indexes = array_values(array_unique($indexes));
                        sort($indexes);

                        return $indexes;
                    };

                    $selectedIndexes = $toOptionIndexes($jawabanSiswaArr);
                    $correctIndexes = $toOptionIndexes($kunciArr);
                    $benar = $correctIndexes !== null
                        && $correctIndexes !== []
                        && $selectedIndexes === $correctIndexes;
                } else {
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

        $persentase = $totalPoinNonEssay > 0
            ? max(0, min(100, (int) round(($poinDapat / $totalPoinNonEssay) * 100)))
            : 0;
        $nilaiAkhir = $persentase;
        $lulus = $persentase >= $settings->kkm;
        $pesan = $lulus
            ? 'Selamat! Nilaimu sudah memenuhi KKM. Pertahankan semangat belajarmu!'
            : 'Belum lulus kali ini. Pelajari kembali materi yang belum dikuasai, lalu coba lagi. Jangan menyerah, kamu pasti bisa!';

        $user = $request->user();
        if ($user) {
            $userType = get_class($user);
            DB::transaction(function () use ($user, $userType, $settings, $nilaiAkhir, $soalList) {
                $materiId = $this->resolveMateriId($settings);

                if ($materiId) {
                    $jumlahRiwayat = RiwayatNilai::where('user_id', $user->id)
                        ->where('user_type', $userType)
                        ->where('kuis_settings_id', $settings->id)
                        ->where('jenis', 'kuis')
                        ->count();

                    // Simpan setiap percobaan ke riwayat_nilai
                    RiwayatNilai::create([
                        'user_id' => $user->id,
                        'user_type' => $userType,
                        'materi_id' => $materiId,
                        'kuis_settings_id' => $settings->id,
                        'total_soal' => $soalList->count(),
                        'jenis' => 'kuis',
                        'nilai' => $nilaiAkhir,
                        'percobaan_ke' => $jumlahRiwayat + 1,
                    ]);

                    $nilaiTerbaik = RiwayatNilai::where('user_id', $user->id)
                        ->where('user_type', $userType)
                        ->where('kuis_settings_id', $settings->id)
                        ->where('jenis', 'kuis')
                        ->where('total_soal', $soalList->count())
                        ->max('nilai');
                    $lulusTerbaik = $nilaiTerbaik >= $settings->kkm;

                    $existingProgress = ProgressBelajar::where('user_id', $user->id)
                        ->where('user_type', $userType)
                        ->where('materi_id', $materiId)
                        ->first();

                    if ($existingProgress) {
                        $existingProgress->update([
                            'nilai_kuis' => $nilaiTerbaik,
                            'nilai_akhir' => $nilaiTerbaik,
                            'persentase_selesai' => $nilaiTerbaik,
                            'status' => 'selesai',
                            'status_selesai' => (bool) ($existingProgress->status_selesai || $lulusTerbaik),
                            'selesai_belajar' => now(),
                        ]);
                    } else {
                        ProgressBelajar::updateOrCreate(
                            [
                                'user_id' => $user->id,
                                'user_type' => $userType,
                                'materi_id' => $materiId,
                            ],
                            [
                                'nilai_kuis' => $nilaiTerbaik,
                                'nilai_akhir' => $nilaiTerbaik,
                                'status_selesai' => $lulusTerbaik,
                                'persentase_selesai' => $nilaiTerbaik,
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
                'pesan' => $pesan,
                'hasil_per_soal' => $hasilPerSoal,
            ],
        ]);
    }

    private function formatSoal(KuisTik $soal): array
    {
        $opsi = $soal->opsi_jawaban ?? [];
        $penj = $soal->penjelasan_opsi ?? [];
        $gambarOpsi = [];
        $gambarPertanyaan = [];
        foreach ($soal->attachments as $attachment) {
            if (! $attachment->isImage()) {
                continue;
            }

            if (preg_match('/^opsi-([A-E])-/i', $attachment->nama_file, $matches)) {
                $gambarOpsi[strtoupper($matches[1])] = $this->quizImageUrl($attachment);
            } else {
                $gambarPertanyaan[] = $this->quizImageUrl($attachment);
            }
        }

        if ($gambarOpsi !== []) {
            $lastImageIndex = max(array_map(
                static fn ($letter) => ord($letter) - ord('A'),
                array_keys($gambarOpsi)
            ));
            while (count($opsi) <= $lastImageIndex) {
                $opsi[] = '';
            }
        }

        $rawKunci = $soal->kunci_jawaban;
        $kunciArr = is_array($rawKunci) ? $rawKunci : [$rawKunci];

        // Cari semua index opsi yang benar berdasarkan kunci_jawaban
        $correctIndices = [];
        foreach ($opsi as $idx => $optText) {
            $optStr = strtolower(trim((string)$optText));
            $letterStr = strtolower(chr(65 + $idx)); // 'a', 'b', 'c', ...
            $idxStr = (string)$idx;

            foreach ($kunciArr as $k) {
                $kStr = strtolower(trim((string)$k));
                if ($kStr === $optStr || $kStr === $letterStr || $kStr === $idxStr) {
                    $correctIndices[] = $idx;
                    break;
                }
            }
        }
        $correctIndices = array_values(array_unique($correctIndices));
        $correctIndex = $correctIndices[0] ?? 0;

        // Ambil penjelasan yang sesuai (jika guru mengisi penjelasan)
        $penjelasan = null;
        if (isset($penj[$correctIndex]) && !empty(trim((string)$penj[$correctIndex])) && strtolower(trim((string)$penj[$correctIndex])) !== 'null') {
            $penjelasan = trim((string)$penj[$correctIndex]);
        }

        $opsiDenganPenj = collect($opsi)->map(function ($o, $i) use ($penj, $gambarOpsi) {
            $letter = chr(65 + $i);

            return [
                'teks' => $o,
                'penjelasan' => $penj[$i] ?? null,
                'gambar' => $gambarOpsi[$letter] ?? null,
            ];
        })->values()->toArray();

        return [
            'id' => $soal->id,
            'tipe' => $soal->tipe,
            'pertanyaan' => $soal->pertanyaan,
            'gambar_pertanyaan' => $gambarPertanyaan,
            'poin' => $soal->poin,
            'waktu' => $soal->waktu,
            'correct_index' => $correctIndex,
            'correct_indices' => $correctIndices,
            'penjelasan' => $penjelasan,
            'opsi' => $opsiDenganPenj,
        ];
    }

    private function quizImageUrl(Attachment $attachment): string
    {
        return '/api/kuis/gambar/'.$attachment->id;
    }

    private function findPublishedSettings($identifier): ?KuisSettings
    {
        $query = KuisSettings::where('status', 'published');

        if (! is_numeric($identifier)) {
            return $query->where('id_kuis', $identifier)->first();
        }

        return (clone $query)->whereKey((int) $identifier)->first()
            ?? $query->where('materi_id', (int) $identifier)->first();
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
